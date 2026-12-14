-- Keep the legacy zone summary usable when an operator assigns many destinations.
ALTER TABLE zones MODIFY villes_ids TEXT NOT NULL;
