-- The rules of a form ("if ... then ..."), see FormsRules. NULL means no rules.
ALTER TABLE forms_definitions ADD COLUMN rules_json JSON NULL AFTER fields_json;
