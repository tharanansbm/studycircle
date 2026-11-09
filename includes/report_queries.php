<?php
// OWNER: Member 6 (Admin and Reports)
// All report queries live here so admin/reports.php (screen) and admin/report_export.php (CSV) use the same data.
function report_queries() {
    return [
        'downloads_by_subject' => ['title' => 'Downloads by subject', 'sql' =>
            "SELECT s.code AS Code, s.name AS Subject, COUNT(m.id) AS Materials, COALESCE(SUM(m.download_count), 0) AS Downloads
             FROM subjects s LEFT JOIN materials m ON m.subject_id = s.id AND m.status = 'approved'
             GROUP BY s.id, s.code, s.name ORDER BY Downloads DESC, s.name"],

        'top_downloaded' => ['title' => 'Most downloaded materials (top 10)', 'sql' =>
            "SELECT m.title AS Title, s.code AS Subject, u.full_name AS Uploader, m.download_count AS Downloads
             FROM materials m JOIN subjects s ON s.id = m.subject_id JOIN users u ON u.id = m.uploader_id
             WHERE m.status = 'approved' ORDER BY m.download_count DESC, m.title LIMIT 10"],

        'top_rated' => ['title' => 'Top rated materials (top 10)', 'sql' =>
            "SELECT m.title AS Title, s.code AS Subject, ROUND(AVG(r.rating), 2) AS Avg_rating, COUNT(r.id) AS Ratings
             FROM materials m JOIN subjects s ON s.id = m.subject_id JOIN material_ratings r ON r.material_id = m.id
             WHERE m.status = 'approved' GROUP BY m.id, m.title, s.code ORDER BY Avg_rating DESC, Ratings DESC LIMIT 10"],

        'materials_by_status' => ['title' => 'Materials by approval status', 'sql' =>
            "SELECT status AS Status, COUNT(*) AS Materials FROM materials GROUP BY status ORDER BY Materials DESC"],

        'new_users_month' => ['title' => 'New users per month (last 12 months)', 'sql' =>
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS Period, COUNT(*) AS New_users
             FROM users GROUP BY DATE_FORMAT(created_at, '%Y-%m') ORDER BY Period DESC LIMIT 12"],

        'top_contributors' => ['title' => 'Most active students (top 10)', 'sql' =>
            "SELECT z.* FROM (
                SELECT t.*, (t.Uploads + t.Questions + t.Answers + t.Comments) AS Total FROM (
                    SELECT u.full_name AS Student, u.student_id AS Student_ID,
                        (SELECT COUNT(*) FROM materials x WHERE x.uploader_id = u.id) AS Uploads,
                        (SELECT COUNT(*) FROM forum_questions q WHERE q.user_id = u.id) AS Questions,
                        (SELECT COUNT(*) FROM forum_answers a WHERE a.user_id = u.id) AS Answers,
                        (SELECT COUNT(*) FROM material_comments c WHERE c.user_id = u.id) AS Comments
                    FROM users u) t) z
             WHERE z.Total > 0 ORDER BY z.Total DESC, z.Student LIMIT 10"],

        'forum_by_subject' => ['title' => 'Forum activity by subject', 'sql' =>
            "SELECT COALESCE(s.name, 'General') AS Subject, COUNT(DISTINCT fq.id) AS Questions, COUNT(fa.id) AS Answers
             FROM forum_questions fq LEFT JOIN subjects s ON s.id = fq.subject_id LEFT JOIN forum_answers fa ON fa.question_id = fq.id
             GROUP BY fq.subject_id, s.name ORDER BY Questions DESC"],

        'top_groups' => ['title' => 'Largest study groups (top 10)', 'sql' =>
            "SELECT g.name AS Group_name, COALESCE(s.code, '-') AS Subject, COUNT(gm.id) AS Members,
                    (SELECT COUNT(*) FROM study_sessions ss WHERE ss.group_id = g.id) AS Sessions
             FROM study_groups g LEFT JOIN subjects s ON s.id = g.subject_id LEFT JOIN group_members gm ON gm.group_id = g.id
             GROUP BY g.id, g.name, s.code ORDER BY Members DESC, g.name LIMIT 10"],

        'users_by_programme' => ['title' => 'Students by programme', 'sql' =>
            "SELECT programme AS Programme, COUNT(*) AS Students FROM users GROUP BY programme ORDER BY Students DESC"],
    ];
}

// Runs one report. Returns [] when the table does not exist yet (module not merged / SQL not imported).
function run_report(PDO $pdo, $key) {
    $all = report_queries();
    if (!isset($all[$key])) return [];
    try { return $pdo->query($all[$key]['sql'])->fetchAll(); }
    catch (PDOException $e) { return []; }
}

// Safe COUNT helper for dashboards.
function count_of(PDO $pdo, $sql) {
    try { return (int)$pdo->query($sql)->fetchColumn(); }
    catch (PDOException $e) { return 0; }
}
