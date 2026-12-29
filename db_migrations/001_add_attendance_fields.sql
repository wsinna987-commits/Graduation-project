-- Migration: add fields to attendance_records to store scan/beacon/source info
ALTER TABLE attendance_records
  ADD COLUMN position_source VARCHAR(32) DEFAULT NULL,
  ADD COLUMN beacon_id VARCHAR(128) DEFAULT NULL,
  ADD COLUMN beacon_rssi INT DEFAULT NULL;

-- Note: run this SQL once in your database to add the columns.
