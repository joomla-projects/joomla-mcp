import { createHmac } from 'node:crypto';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

/**
 * Derives the token of an MCP client from its stored seed, the way the component does it: the token is the HMAC of
 * the seed with the secret of the site.
 *
 * @param {object} client The id and the seed of the client
 * @param {object} config The configuration
 *
 * @returns {string} The token to send as bearer token
 */
function mcpClientToken({ id, seed }, config) {
  const configuration = readFileSync(join(config.expose.cmsPath, 'configuration.php'), 'utf8');
  const secret = configuration.match(/\$secret\s*=\s*'([^']*)'/);

  if (!secret) {
    throw new Error('The secret of the site was not found in configuration.php');
  }

  const hmac = createHmac('sha256', secret[1]).update(Buffer.from(seed, 'base64')).digest('hex');

  return Buffer.from(`sha256:${id}:${hmac}`).toString('base64');
}

export { mcpClientToken };
