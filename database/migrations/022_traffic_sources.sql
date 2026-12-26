-- Traffic per referring site (host of the Referer, "www." removed; '' = direct, '*' = other sites), per domain and UTC day.
CREATE TABLE IF NOT EXISTS traffic_sources(
  domain_id INTEGER NOT NULL REFERENCES domains(id) ON DELETE CASCADE,
  day TEXT NOT NULL,
  host TEXT NOT NULL,
  hits INTEGER NOT NULL DEFAULT 0,
  bytes INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY(domain_id, day, host)
);
