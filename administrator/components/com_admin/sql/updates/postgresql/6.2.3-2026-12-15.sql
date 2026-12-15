CREATE TABLE IF NOT EXISTS "#__mcp" (
  "id" serial NOT NULL,
  "client_name" varchar(255) DEFAULT '' NOT NULL,
  "client_token" varchar(255) DEFAULT '' NOT NULL,
  "user_id" bigint DEFAULT 0 NOT NULL,
  "username" varchar(255) DEFAULT '' NOT NULL,
  "capabilities" varchar(5120) DEFAULT '' NOT NULL,
  "state" smallint DEFAULT 0 NOT NULL,
  "ordering" bigint DEFAULT 0 NOT NULL,
  "params" text,
  "checked_out" integer DEFAULT 0 NOT NULL,
  "checked_out_time" timestamp without time zone,
  "publish_up" timestamp without time zone,
  "publish_down" timestamp without time zone,
  "reset" timestamp without time zone,
  "created" timestamp without time zone NOT NULL,
  "created_by" bigint DEFAULT 0 NOT NULL,
  "created_by_alias" varchar(255) DEFAULT '' NOT NULL,
  "modified" timestamp without time zone NOT NULL,
  "modified_by" bigint DEFAULT 0 NOT NULL,
  "version" bigint DEFAULT 1 NOT NULL,
  "version_note" text,
  PRIMARY KEY ("id")
);

CREATE INDEX IF NOT EXISTS "#__mcp_idx_state" ON "#__mcp" ("state");

INSERT INTO "#__extensions" ("package_id", "name", "type", "element", "folder", "client_id", "enabled", "access", "protected", "locked", "manifest_cache", "params", "custom_data", "ordering", "state")
SELECT 0, 'com_mcp', 'component', 'com_mcp', '', 1, 1, 1, 0, 1, '', '{}', '', 0, 0
WHERE NOT EXISTS (SELECT * FROM "#__extensions" e WHERE e."type" = 'component' AND e."element" = 'com_mcp' AND e."folder" = '' AND e."client_id" = 1);

INSERT INTO "#__extensions" ("package_id", "name", "type", "element", "folder", "client_id", "enabled", "access", "protected", "locked", "manifest_cache", "params", "custom_data", "ordering", "state")
SELECT 0, 'plg_mcp_joomla', 'plugin', 'joomla', 'mcp', 0, 1, 1, 0, 1, '', '{}', '', 1, 0
WHERE NOT EXISTS (SELECT * FROM "#__extensions" e WHERE e."type" = 'plugin' AND e."element" = 'joomla' AND e."folder" = 'mcp' AND e."client_id" = 0);

INSERT INTO "#__extensions" ("package_id", "name", "type", "element", "folder", "client_id", "enabled", "access", "protected", "locked", "manifest_cache", "params", "custom_data", "ordering", "state")
SELECT 0, 'plg_webservices_mcp', 'plugin', 'mcp', 'webservices', 0, 1, 1, 0, 1, '', '{}', '', 19, 0
WHERE NOT EXISTS (SELECT * FROM "#__extensions" e WHERE e."type" = 'plugin' AND e."element" = 'mcp' AND e."folder" = 'webservices' AND e."client_id" = 0);
