/**
 * Yields every combination of the values a tool requires for its context, such as the application of a menu or the
 * extension of a category. The schema of the tool lists them as an enum.
 */
function contextsOf(tool) {
  const names = (tool.inputSchema.required ?? []).filter((name) => tool.inputSchema.properties[name].enum);

  return names.reduce(
    (contexts, name) => contexts.flatMap((context) => tool.inputSchema.properties[name].enum.map((value) => ({ ...context, [name]: value }))),
    [{}],
  );
}

describe('Test that the web service tools of the MCP server', () => {
  it('answer every list and every single record as their output schema says', () => {
    // A record for the lists a new site has nothing in
    cy.db_createArticle({ title: 'automated test article' });
    cy.db_createTag({ title: 'automated test tag' });
    cy.db_createContact({ name: 'automated test contact' });
    cy.db_createBanner({ name: 'automated test banner' });
    cy.db_createBannerClient({ name: 'automated test banner client' });
    cy.db_createNewsFeed({ name: 'automated test feed' });
    cy.db_createPrivacyRequest({ email: 'automated-test@example.com' });
    cy.db_createPrivacyConsent({ subject: 'automated test consent' });

    const seeded = [
      'content.articles', 'tags.tags', 'contact.contact', 'banners.banners', 'banners.clients', 'newsfeeds.feeds',
      'privacy.requests', 'privacy.consents', 'users.users', 'users.groups', 'users.levels', 'menus.menus', 'menus.items',
      'modules.modules', 'templates.styles', 'plugins.plugins', 'languages.languages',
    ];

    cy.mcp_createClient().then((token) => cy.mcp_request(token, 'tools/list').then(({ tools }) => {
      const byName = Object.fromEntries(tools.map((tool) => [tool.name, tool]));
      const lists = tools.filter((tool) => tool.name.endsWith('.list'));
      const problems = [];
      const filled = new Set();

      expect(lists, 'list tools').to.have.length.greaterThan(0);

      lists.forEach((list) => {
        const resource = list.name.substring(0, list.name.length - '.list'.length);
        const single = byName[`${resource}.get`];

        contextsOf(list).forEach((context) => {
          cy.mcp_checkTool(token, list, context).then(({ errors, content }) => {
            problems.push(...errors);

            const first = content?.items?.[0];

            if (first === undefined) {
              return;
            }

            filled.add(resource);

            if (single) {
              cy.mcp_checkTool(token, single, { ...context, id: first.id }).then((result) => problems.push(...result.errors));
            }
          });
        });
      });

      cy.then(() => {
        expect(problems, 'answers that do not match their schema').to.deep.equal([]);
        expect(seeded.filter((resource) => !filled.has(resource)), 'lists that have records but returned none').to.deep.equal([]);
      });
    }));
  });
});
