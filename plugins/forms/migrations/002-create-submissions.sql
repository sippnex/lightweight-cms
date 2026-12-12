-- Entries of a repeated form are rows of their own. parent_id is the submission they were sent with,
-- parent_field the key of the field that repeats the form.
CREATE TABLE IF NOT EXISTS forms_submissions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  form_id INT UNSIGNED NOT NULL,
  parent_id INT UNSIGNED NULL,
  parent_field VARCHAR(20) NULL,
  data_json JSON NOT NULL,
  page VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_forms_submissions_form (form_id),
  INDEX idx_forms_submissions_parent (parent_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
