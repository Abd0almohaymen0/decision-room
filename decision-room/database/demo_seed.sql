-- ============================================================================
-- DECISION ROOM — Optional Demo Seed Data (For Testing / Evaluation Only)
-- Import AFTER database/decision_room.sql
--
-- Demo Credentials:
--   Email:    demo@decisionroom.local
--   Password: password
-- ============================================================================

USE `decision_room`;

-- Standard bcrypt hash for the demo password "password"
INSERT INTO `users` (`name`, `email`, `password`)
VALUES (
    'Alex Morgan',
    'demo@decisionroom.local',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
);

SET @demo_user_id = LAST_INSERT_ID();

-- Sample Completed Decision: Choosing a Laptop
INSERT INTO `decisions` (`user_id`, `title`, `description`, `category`, `status`)
VALUES (
    @demo_user_id,
    'Choosing a Laptop for Computer Science',
    'Comparing three ultrabooks for daily software engineering, compiling, and portability on campus.',
    'Technology',
    'completed'
);

SET @dec_id = LAST_INSERT_ID();

-- 3 Alternatives
INSERT INTO `options` (`decision_id`, `name`, `description`) VALUES
    (@dec_id, 'ThinkPad X1 Carbon', 'Lightweight business ultrabook with Linux support and durable keyboard.'),
    (@dec_id, 'MacBook Air M3', 'Silent fanless design, exceptional battery life, macOS Unix environment.'),
    (@dec_id, 'Dell XPS 13', 'Compact display, competitive mid-range pricing, solid Windows performance.');

SET @opt_1 = LAST_INSERT_ID();
SET @opt_2 = @opt_1 + 1;
SET @opt_3 = @opt_1 + 2;

-- 4 Criteria totaling 100.00%
INSERT INTO `criteria` (`decision_id`, `name`, `description`, `weight`) VALUES
    (@dec_id, 'Price', 'Overall affordability and value for student budget (10 = most affordable).', 40.00),
    (@dec_id, 'Quality', 'Build durability, display clarity, and keyboard comfort.', 30.00),
    (@dec_id, 'Performance', 'CPU speed, memory bandwidth, and multitasking under load.', 20.00),
    (@dec_id, 'Maintenance', 'Repairability, warranty coverage, and long-term reliability.', 10.00);

SET @crit_1 = LAST_INSERT_ID();
SET @crit_2 = @crit_1 + 1;
SET @crit_3 = @crit_1 + 2;
SET @crit_4 = @crit_1 + 3;

-- Ratings (1-10)
-- ThinkPad X1 Carbon: (0.40*6) + (0.30*9) + (0.20*8) + (0.10*9) = 2.40 + 2.70 + 1.60 + 0.90 = 7.60
-- MacBook Air M3:     (0.40*8) + (0.30*9) + (0.20*9) + (0.10*7) = 3.20 + 2.70 + 1.80 + 0.70 = 8.40
-- Dell XPS 13:        (0.40*9) + (0.30*7) + (0.20*8) + (0.10*8) = 3.60 + 2.10 + 1.60 + 0.80 = 8.10
INSERT INTO `ratings` (`option_id`, `criterion_id`, `score`) VALUES
    (@opt_1, @crit_1, 6), (@opt_1, @crit_2, 9), (@opt_1, @crit_3, 8), (@opt_1, @crit_4, 9),
    (@opt_2, @crit_1, 8), (@opt_2, @crit_2, 9), (@opt_2, @crit_3, 9), (@opt_2, @crit_4, 7),
    (@opt_3, @crit_1, 9), (@opt_3, @crit_2, 7), (@opt_3, @crit_3, 8), (@opt_3, @crit_4, 8);
