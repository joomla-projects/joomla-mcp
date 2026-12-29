/**
 * Creates an MCP client for the first super user and yields its token.
 *
 * The client is a row of the database, so it is removed with the other inserted items after the test.
 *
 * @returns Chainable<string> The token to send as bearer token
 */
Cypress.Commands.add('mcp_createClient', () => {
  // Any 32 bytes do as a seed, the token is derived from it with the secret of the site
  const seed = btoa(Array.from(crypto.getRandomValues(new Uint8Array(32)), (byte) => String.fromCharCode(byte)).join(''));

  return cy.task('queryDB', 'SELECT u.id, u.username FROM #__users u JOIN #__user_usergroup_map m ON m.user_id = u.id WHERE m.group_id = 8 ORDER BY u.id')
    .then((users) => cy.task(
      'queryDB',
      'INSERT INTO #__mcp (client_name, client_token, user_id, username, state, params, created, modified, created_by_alias)'
      + ` VALUES ('automated test client', '${seed}', '${users[0].id}', '${users[0].username}', '1', '{}', '2023-01-01 20:00:00', '2023-01-01 20:00:00', '')`,
    ))
    .then((info) => cy.task('mcpClientToken', { id: info.insertId, seed }));
});

/**
 * Sends a request to the MCP endpoint and yields the result of the JSON-RPC answer.
 *
 * @param {string} token The token of the client
 * @param {string} method The method, e.g. tools/list
 * @param {object} [params] The parameters of the method
 *
 * @returns Chainable<object> The result
 */
Cypress.Commands.add('mcp_request', (token, method, params = {}) => cy.request({
  method: 'POST',
  url: '/api/index.php/v1/mcp',
  body: {
    jsonrpc: '2.0', id: 1, method, params,
  },
  headers: {
    Authorization: `Bearer ${token}`,
    Accept: 'application/json, text/event-stream',
    'MCP-Protocol-Version': '2025-06-18',
    // The endpoint keeps no sessions, but the protocol asks for the header after the handshake
    'Mcp-Session-Id': 'automated-test',
  },
  json: true,
  log: false,
}).then((response) => {
  expect(response.body, `answer to ${method}`).to.have.property('result');

  return response.body.result;
}));

/**
 * Checks a value against a JSON schema and collects what does not match. It knows the keywords the tool schemas
 * use: type, enum, anyOf, format date-time, properties, required, additionalProperties and items.
 *
 * A problem is a place and the rule broken there. The rows of a list share their place, so a rule that every row
 * breaks is one problem, whatever the values are; one of them is kept with it.
 *
 * @param {object} schema The schema
 * @param {*} value The value
 * @param {string} path Where the value is, for the messages
 * @param {Map<string, string|undefined>} errors The problems, each with a value that shows it where there is one
 */
function validate(schema, value, path, errors) {
  if (schema.anyOf) {
    if (!schema.anyOf.some((candidate) => {
      const candidateErrors = new Map();
      validate(candidate, value, path, candidateErrors);

      return candidateErrors.size === 0;
    })) {
      errors.set(`${path}: matches none of anyOf`);
    }

    return;
  }

  // PHP has one kind of array, so an object without properties arrives as an empty list. It is checked as the empty
  // object it stands for, which lacks whatever the schema requires.
  if (Array.isArray(value) && value.length === 0 && [].concat(schema.type).includes('object') && ![].concat(schema.type).includes('array')) {
    validate(schema, {}, path, errors);

    return;
  }

  const isObject = value !== null && typeof value === 'object' && !Array.isArray(value);

  if (schema.type) {
    const types = [].concat(schema.type);
    const matches = types.some((type) => ({
      integer: Number.isInteger(value),
      number: typeof value === 'number',
      string: typeof value === 'string',
      boolean: typeof value === 'boolean',
      null: value === null,
      array: Array.isArray(value),
      object: isObject,
    })[type]);

    if (!matches) {
      errors.set(`${path}: expected ${types.join('|')}`, JSON.stringify(value).substring(0, 40));

      return;
    }
  }

  if (schema.enum && !schema.enum.includes(value)) {
    errors.set(`${path}: not in the enum`, JSON.stringify(value));
  }

  if (schema.format === 'date-time' && typeof value === 'string' && !/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d(\.\d+)?(Z|[+-]\d\d:\d\d)$/.test(value)) {
    errors.set(`${path}: no RFC 3339 date`, value);
  }

  if (isObject) {
    (schema.required ?? []).filter((name) => !(name in value)).forEach((name) => errors.set(`${path}: ${name} is missing`));

    Object.keys(value).forEach((name) => {
      if (schema.properties && schema.properties[name]) {
        validate(schema.properties[name], value[name], `${path}.${name}`, errors);
      } else if (schema.additionalProperties === false) {
        errors.set(`${path}: ${name} is not declared`);
      }
    });
  } else if (Array.isArray(value) && schema.items) {
    value.forEach((item) => validate(schema.items, item, `${path}[]`, errors));
  }
}

/**
 * Calls a tool and yields what is wrong with its answer: nothing when the tool succeeds and its structured content
 * matches its output schema.
 *
 * @param {string} token The token of the client
 * @param {object} tool The tool as tools/list describes it
 * @param {object} args The arguments
 *
 * @returns Chainable<{errors: string[], content: object}> The problems and the structured content
 */
Cypress.Commands.add('mcp_checkTool', (token, tool, args) => cy.mcp_request(token, 'tools/call', { name: tool.name, arguments: args })
  .then((result) => {
    const label = `${tool.name} ${JSON.stringify(args)}`;

    if (result.isError) {
      return { errors: [`${label}: ${result.content[0].text.replace(/\s+/g, ' ').substring(0, 200)}`], content: null };
    }

    if (!result.structuredContent) {
      return { errors: [`${label}: no structured content`], content: null };
    }

    const errors = new Map();
    validate(tool.outputSchema, result.structuredContent, '$', errors);

    return {
      errors: Array.from(errors, ([problem, value]) => `${label}: ${problem}${value === undefined ? '' : `, got ${value}`}`),
      content: result.structuredContent,
    };
  }));
