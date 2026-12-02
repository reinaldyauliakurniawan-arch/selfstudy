-- Just Speak LMS schema. Import via phpMyAdmin.
SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','tutor','student') NOT NULL,
  must_change_password TINYINT NOT NULL DEFAULT 1,
  is_active TINYINT NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_username (username),
  KEY idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL,
  ip VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  KEY idx_user_time (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  `key` VARCHAR(50) NOT NULL PRIMARY KEY,
  value TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE programs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(6) NOT NULL,
  certificate_text VARCHAR(300) NOT NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE classes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  program_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  total_sessions SMALLINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_name (name),
  CONSTRAINT fk_classes_program FOREIGN KEY (program_id) REFERENCES programs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE class_tutors (
  class_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (class_id, user_id),
  KEY idx_user (user_id),
  CONSTRAINT fk_ct_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_ct_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE class_students (
  class_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (class_id, user_id),
  KEY idx_user (user_id),
  CONSTRAINT fk_cs_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_cs_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE skill_tags (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE passages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('reading','listening') NOT NULL,
  title VARCHAR(200) NULL,
  body_text TEXT NULL,
  drive_file_id VARCHAR(100) NULL,
  transcript TEXT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_passages_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE questions (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  passage_id INT UNSIGNED NULL,
  type ENUM('mc','fill') NOT NULL,
  prompt TEXT NOT NULL,
  options TEXT NULL,
  correct_option TINYINT NULL,
  accepted_answers TEXT NULL,
  explanation TEXT NOT NULL,
  points TINYINT NOT NULL DEFAULT 1,
  is_archived TINYINT NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_passage (passage_id),
  KEY idx_archived (is_archived, id),
  CONSTRAINT fk_q_passage FOREIGN KEY (passage_id) REFERENCES passages(id),
  CONSTRAINT fk_q_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE question_skill_tags (
  question_id INT UNSIGNED NOT NULL,
  skill_tag_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (question_id, skill_tag_id),
  KEY idx_tag (skill_tag_id),
  CONSTRAINT fk_qst_q FOREIGN KEY (question_id) REFERENCES questions(id),
  CONSTRAINT fk_qst_t FOREIGN KEY (skill_tag_id) REFERENCES skill_tags(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(120) NOT NULL,
  description VARCHAR(500) NULL,
  mode ENUM('normal','toefl') NOT NULL,
  timer_policy ENUM('off','student_choice','always_on') NOT NULL,
  time_limit_minutes SMALLINT UNSIGNED NULL,
  show_review TINYINT NOT NULL DEFAULT 1,
  max_attempts TINYINT UNSIGNED NULL,
  visibility ENUM('classes','all') NOT NULL DEFAULT 'classes',
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_status (status),
  CONSTRAINT fk_tests_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE test_classes (
  test_id INT UNSIGNED NOT NULL,
  class_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (test_id, class_id),
  KEY idx_class (class_id),
  CONSTRAINT fk_tc_test FOREIGN KEY (test_id) REFERENCES tests(id),
  CONSTRAINT fk_tc_class FOREIGN KEY (class_id) REFERENCES classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE test_sections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  test_id INT UNSIGNED NOT NULL,
  position TINYINT UNSIGNED NOT NULL,
  section_type ENUM('general','listening','structure','reading') NOT NULL,
  title VARCHAR(120) NOT NULL,
  time_limit_minutes SMALLINT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_test (test_id, position),
  CONSTRAINT fk_ts_test FOREIGN KEY (test_id) REFERENCES tests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE section_questions (
  section_id INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  position SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (section_id, question_id),
  KEY idx_question (question_id),
  CONSTRAINT fk_sq_section FOREIGN KEY (section_id) REFERENCES test_sections(id),
  CONSTRAINT fk_sq_question FOREIGN KEY (question_id) REFERENCES questions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  test_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  kind ENUM('full','retry') NOT NULL DEFAULT 'full',
  parent_attempt_id INT UNSIGNED NULL,
  is_timed TINYINT NOT NULL DEFAULT 0,
  status ENUM('in_progress','submitted') NOT NULL DEFAULT 'in_progress',
  current_section_position TINYINT UNSIGNED NULL,
  deadline_at DATETIME NULL,
  started_at DATETIME NOT NULL,
  submitted_at DATETIME NULL,
  duration_seconds INT UNSIGNED NULL,
  score_normal TINYINT UNSIGNED NULL,
  score_toefl SMALLINT UNSIGNED NULL,
  section_scores TEXT NULL,
  correct_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  wrong_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  unanswered_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  KEY idx_user_status (user_id, status),
  KEY idx_test (test_id),
  CONSTRAINT fk_att_test FOREIGN KEY (test_id) REFERENCES tests(id),
  CONSTRAINT fk_att_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_att_parent FOREIGN KEY (parent_attempt_id) REFERENCES attempts(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attempt_answers (
  attempt_id INT UNSIGNED NOT NULL,
  question_id INT UNSIGNED NOT NULL,
  section_id INT UNSIGNED NOT NULL,
  position SMALLINT UNSIGNED NOT NULL,
  selected_option TINYINT NULL,
  answer_text VARCHAR(200) NULL,
  is_flagged TINYINT NOT NULL DEFAULT 0,
  is_correct TINYINT NULL,
  correct_snapshot TEXT NULL,
  answered_at DATETIME NULL,
  PRIMARY KEY (attempt_id, question_id),
  KEY idx_question (question_id),
  CONSTRAINT fk_aa_attempt FOREIGN KEY (attempt_id) REFERENCES attempts(id),
  CONSTRAINT fk_aa_question FOREIGN KEY (question_id) REFERENCES questions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE toefl_conversion (
  section_type ENUM('listening','structure','reading') NOT NULL,
  raw TINYINT UNSIGNED NOT NULL,
  scaled TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (section_type, raw)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cognitive_params (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  program_id INT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  description VARCHAR(300) NULL,
  position TINYINT UNSIGNED NOT NULL,
  is_active TINYINT NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_program (program_id, position),
  CONSTRAINT fk_cp_program FOREIGN KEY (program_id) REFERENCES programs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cognitive_param_skill_tags (
  param_id INT UNSIGNED NOT NULL,
  skill_tag_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (param_id, skill_tag_id),
  CONSTRAINT fk_cpst_p FOREIGN KEY (param_id) REFERENCES cognitive_params(id),
  CONSTRAINT fk_cpst_t FOREIGN KEY (skill_tag_id) REFERENCES skill_tags(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE score_bands (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  min_score TINYINT UNSIGNED NOT NULL,
  max_score TINYINT UNSIGNED NOT NULL,
  label VARCHAR(40) NOT NULL,
  meaning VARCHAR(300) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE certificate_design (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  background_path VARCHAR(255) NULL,
  fields TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE certificate_sequences (
  program_id INT UNSIGNED NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  last_number INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (program_id, year),
  CONSTRAINT fk_seq_program FOREIGN KEY (program_id) REFERENCES programs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  class_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  attended_sessions SMALLINT UNSIGNED NULL,
  affective_comment TEXT NULL,
  comment_by INT UNSIGNED NULL,
  issue_certificate TINYINT NOT NULL DEFAULT 0,
  certificate_number VARCHAR(40) NULL,
  status ENUM('draft','released') NOT NULL DEFAULT 'draft',
  released_at DATETIME NULL,
  edited_after_release_at DATETIME NULL,
  updated_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_class_student (class_id, student_id),
  UNIQUE KEY uq_cert (certificate_number),
  KEY idx_student (student_id, status),
  CONSTRAINT fk_r_class FOREIGN KEY (class_id) REFERENCES classes(id),
  CONSTRAINT fk_r_student FOREIGN KEY (student_id) REFERENCES users(id),
  CONSTRAINT fk_r_comment_by FOREIGN KEY (comment_by) REFERENCES users(id),
  CONSTRAINT fk_r_updated_by FOREIGN KEY (updated_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE report_scores (
  report_id INT UNSIGNED NOT NULL,
  param_id INT UNSIGNED NOT NULL,
  score TINYINT UNSIGNED NOT NULL,
  param_name VARCHAR(60) NOT NULL,
  band_label VARCHAR(40) NOT NULL,
  band_meaning VARCHAR(300) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (report_id, param_id),
  KEY idx_param (param_id),
  CONSTRAINT fk_rs_report FOREIGN KEY (report_id) REFERENCES reports(id),
  CONSTRAINT fk_rs_param FOREIGN KEY (param_id) REFERENCES cognitive_params(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default data
INSERT INTO settings (`key`, value) VALUES ('org_name', 'Just Speak'), ('logo_path', NULL);

INSERT INTO score_bands (min_score, max_score, label, meaning) VALUES
(90, 100, 'Excellent', 'Consistently accurate and confident; works independently with minimal errors.'),
(80, 89, 'Very Good', 'Accurate in most situations; occasional minor errors that do not affect meaning.'),
(70, 79, 'Good', 'Generally accurate; some errors appear in more complex tasks.'),
(60, 69, 'Fair', 'Understands the basics but makes frequent errors; needs guided practice.'),
(0, 59, 'Needs Improvement', 'Has difficulty with core skills; needs focused support and regular practice.');

INSERT INTO toefl_conversion (section_type, raw, scaled) VALUES
('listening',0,31),('listening',1,31),('listening',2,31),('listening',3,31),('listening',4,31),('listening',5,31),('listening',6,31),('listening',7,32),('listening',8,32),('listening',9,33),
('listening',10,34),('listening',11,35),('listening',12,37),('listening',13,39),('listening',14,40),('listening',15,41),('listening',16,42),('listening',17,42),('listening',18,43),('listening',19,44),
('listening',20,44),('listening',21,45),('listening',22,46),('listening',23,46),('listening',24,47),('listening',25,48),('listening',26,48),('listening',27,48),('listening',28,49),('listening',29,49),
('listening',30,50),('listening',31,51),('listening',32,51),('listening',33,51),('listening',34,52),('listening',35,53),('listening',36,53),('listening',37,54),('listening',38,55),('listening',39,55),
('listening',40,56),('listening',41,57),('listening',42,58),('listening',43,59),('listening',44,60),('listening',45,61),('listening',46,62),('listening',47,63),('listening',48,64),('listening',49,66),('listening',50,68),
('structure',0,31),('structure',1,31),('structure',2,31),('structure',3,31),('structure',4,31),('structure',5,31),('structure',6,31),('structure',7,31),('structure',8,31),('structure',9,34),
('structure',10,36),('structure',11,38),('structure',12,39),('structure',13,41),('structure',14,42),('structure',15,42),('structure',16,43),('structure',17,44),('structure',18,45),('structure',19,46),
('structure',20,47),('structure',21,48),('structure',22,49),('structure',23,49),('structure',24,50),('structure',25,51),('structure',26,52),('structure',27,53),('structure',28,54),('structure',29,55),
('structure',30,56),('structure',31,57),('structure',32,58),('structure',33,59),('structure',34,60),('structure',35,61),('structure',36,63),('structure',37,64),('structure',38,66),('structure',39,67),('structure',40,68),
('reading',0,31),('reading',1,31),('reading',2,31),('reading',3,31),('reading',4,31),('reading',5,31),('reading',6,31),('reading',7,31),('reading',8,31),('reading',9,31),
('reading',10,31),('reading',11,31),('reading',12,32),('reading',13,35),('reading',14,37),('reading',15,39),('reading',16,41),('reading',17,42),('reading',18,43),('reading',19,44),
('reading',20,45),('reading',21,45),('reading',22,46),('reading',23,47),('reading',24,48),('reading',25,49),('reading',26,49),('reading',27,49),('reading',28,50),('reading',29,51),
('reading',30,51),('reading',31,52),('reading',32,52),('reading',33,53),('reading',34,54),('reading',35,54),('reading',36,54),('reading',37,55),('reading',38,56),('reading',39,56),
('reading',40,57),('reading',41,58),('reading',42,58),('reading',43,59),('reading',44,60),('reading',45,61),('reading',46,62),('reading',47,63),('reading',48,65),('reading',49,66),('reading',50,67);
