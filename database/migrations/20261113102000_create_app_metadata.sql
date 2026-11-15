CREATE TABLE IF NOT EXISTS AppMetadata (
    Key TEXT PRIMARY KEY,
    Value TEXT NOT NULL
);

INSERT OR IGNORE INTO AppMetadata (Key, Value)
VALUES (
    'last_data_change',
    datetime('now', 'localtime')
);