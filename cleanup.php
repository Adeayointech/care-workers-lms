<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Cleanup - Care Workers LMS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-width: 800px;
            width: 100%;
            padding: 3rem;
        }
        
        h1 {
            color: #667eea;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        
        .warning {
            background: #fff3cd;
            border: 2px solid #ffc107;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1.5rem 0;
            color: #856404;
        }
        
        .warning h3 {
            margin-bottom: 0.5rem;
            color: #d32f2f;
        }
        
        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 1rem;
            margin: 1rem 0;
        }
        
        .btn {
            padding: 1rem 2rem;
            border-radius: 8px;
            border: none;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            margin-right: 1rem;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .success {
            background: #d4edda;
            border: 2px solid #28a745;
            border-radius: 8px;
            padding: 1.5rem;
            margin: 1rem 0;
            color: #155724;
        }
        
        .success h3 {
            color: #28a745;
            margin-bottom: 0.5rem;
        }
        
        ul {
            margin-left: 2rem;
            margin-top: 0.5rem;
        }
        
        li {
            margin: 0.5rem 0;
        }
        
        .actions {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗑️ Data Cleanup Tool</h1>
        <p style="color: #666; margin-bottom: 2rem;">Clean up all test data and reset the system for production use.</p>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_cleanup'])) {
            require_once 'config/config.php';
            require_once 'includes/db.php';
            
            try {
                $db = Database::getInstance()->getConnection();
                $db->beginTransaction();
                
                $results = [];
                
                // Delete all learning progress and activities
                $stmt = $db->exec("DELETE FROM progress WHERE id > 0");
                $results[] = "Deleted $stmt progress records";
                
                $stmt = $db->exec("DELETE FROM quiz_attempts WHERE id > 0");
                $results[] = "Deleted $stmt quiz attempts";
                
                $stmt = $db->exec("DELETE FROM submissions WHERE id > 0");
                $results[] = "Deleted $stmt submissions";
                
                $stmt = $db->exec("DELETE FROM feedback WHERE id > 0");
                $results[] = "Deleted $stmt feedback records";
                
                $stmt = $db->exec("DELETE FROM messages WHERE id > 0");
                $results[] = "Deleted $stmt messages";
                
                // Delete all course content
                $stmt = $db->exec("DELETE FROM quiz_questions WHERE id > 0");
                $results[] = "Deleted $stmt quiz questions";
                
                $stmt = $db->exec("DELETE FROM lessons WHERE id > 0");
                $results[] = "Deleted $stmt lessons";
                
                $stmt = $db->exec("DELETE FROM units WHERE id > 0");
                $results[] = "Deleted $stmt units";
                
                $stmt = $db->exec("DELETE FROM courses WHERE id > 0");
                $results[] = "Deleted $stmt courses";
                
                // Delete all enrollments
                $stmt = $db->exec("DELETE FROM enrollments WHERE id > 0");
                $results[] = "Deleted $stmt enrollments";
                
                // Delete all test users (keep only the 3 default accounts)
                $stmt = $db->exec("DELETE FROM users WHERE id > 3");
                $results[] = "Deleted $stmt test users";
                
                // Update default user accounts with new credentials
                $password = 'joyce-mercy';
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Update Admin
                $stmt = $db->prepare("UPDATE users SET email = ?, password_hash = ?, first_name = ?, last_name = ? WHERE id = 1 AND role = 'admin'");
                $adminEmail = 'adminprojectteam@gmail.com';
                $adminFirst = 'Admin';
                $adminLast = 'User';
                $stmt->execute([$adminEmail, $hashedPassword, $adminFirst, $adminLast]);
                $results[] = "Updated admin account: $adminEmail";
                
                // Update Assessor
                $stmt = $db->prepare("UPDATE users SET email = ?, password_hash = ?, first_name = ?, last_name = ? WHERE id = 2 AND role = 'assessor'");
                $assessorEmail = 'joyceprojectteam@gmail.com';
                $assessorFirst = 'Assessor';
                $assessorLast = 'User';
                $stmt->execute([$assessorEmail, $hashedPassword, $assessorFirst, $assessorLast]);
                $results[] = "Updated assessor account: $assessorEmail";
                
                // Update Learner
                $stmt = $db->prepare("UPDATE users SET email = ?, password_hash = ?, first_name = ?, last_name = ? WHERE id = 3 AND role = 'learner'");
                $learnerEmail = 'learnerprojectteam@gmail.com';
                $learnerFirst = 'Learner';
                $learnerLast = 'User';
                $stmt->execute([$learnerEmail, $hashedPassword, $learnerFirst, $learnerLast]);
                $results[] = "Updated learner account: $learnerEmail";
                
                // Reset auto-increment counters
                $tables = ['courses', 'units', 'lessons', 'quiz_questions', 'enrollments', 
                          'progress', 'submissions', 'quiz_attempts', 'feedback', 'messages'];
                foreach ($tables as $table) {
                    $db->query("ALTER TABLE $table AUTO_INCREMENT = 1");
                }
                $db->query("ALTER TABLE users AUTO_INCREMENT = 4");
                $results[] = "Reset all auto-increment counters";
                
                $db->commit();
                
                echo '<div class="success">';
                echo '<h3>✅ Cleanup Completed Successfully!</h3>';
                echo '<p>The following actions were performed:</p>';
                echo '<ul>';
                foreach ($results as $result) {
                    echo '<li>' . htmlspecialchars($result) . '</li>';
                }
                echo '</ul>';
                echo '</div>';
                
                echo '<div class="info-box">';
                echo '<h4>Updated Login Credentials:</h4>';
                echo '<p><strong>Password for all accounts:</strong> joyce-mercy</p>';
                echo '<ul>';
                echo '<li><strong>Admin:</strong> adminprojectteam@gmail.com</li>';
                echo '<li><strong>Assessor:</strong> joyceprojectteam@gmail.com</li>';
                echo '<li><strong>Learner:</strong> learnerprojectteam@gmail.com</li>';
                echo '</ul>';
                echo '</div>';
                
                echo '<div class="warning">';
                echo '<h4>⚠️ Manual File Cleanup Required:</h4>';
                echo '<p>Please manually delete the files in these directories:</p>';
                echo '<ul>';
                echo '<li>uploads/lessons/ - All lesson files</li>';
                echo '<li>uploads/videos/ - All video files</li>';
                echo '<li>uploads/submissions/ - All submission files</li>';
                echo '</ul>';
                echo '<p><strong>Important:</strong> Keep the directories, just delete the files inside them!</p>';
                echo '</div>';
                
                echo '<div class="actions">';
                echo '<a href="index.php" class="btn btn-secondary">Go to Homepage</a>';
                echo '<a href="login.php" class="btn btn-secondary">Login</a>';
                echo '</div>';
                
            } catch (Exception $e) {
                if (isset($db)) {
                    try {
                        if ($db->inTransaction()) {
                            $db->rollBack();
                        }
                    } catch (Exception $rollbackError) {
                        // Ignore rollback errors
                    }
                }
                echo '<div class="warning">';
                echo '<h3>❌ Error During Cleanup</h3>';
                echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
                echo '</div>';
                echo '<div class="actions">';
                echo '<a href="cleanup.php" class="btn btn-secondary">Try Again</a>';
                echo '</div>';
            }
        } else {
            ?>
            <div class="warning">
                <h3>⚠️ WARNING: This action cannot be undone!</h3>
                <p>This will permanently delete:</p>
                <ul>
                    <li>All courses, units, and lessons</li>
                    <li>All quiz questions and attempts</li>
                    <li>All student submissions and feedback</li>
                    <li>All messages between users</li>
                    <li>All learning progress records</li>
                    <li>All enrollments</li>
                    <li>All test user accounts (except the 3 default accounts)</li>
                </ul>
            </div>
            
            <div class="info-box">
                <h4>What will be updated:</h4>
                <ul>
                    <li><strong>Admin account:</strong> adminprojectteam@gmail.com</li>
                    <li><strong>Assessor account:</strong> joyceprojectteam@gmail.com</li>
                    <li><strong>Learner account:</strong> learnerprojectteam@gmail.com</li>
                    <li><strong>Password for all accounts:</strong> joyce-mercy</li>
                </ul>
            </div>
            
            <div class="info-box">
                <h4>📁 After running this cleanup:</h4>
                <p>You will need to manually delete uploaded files from:</p>
                <ul>
                    <li>uploads/lessons/</li>
                    <li>uploads/videos/</li>
                    <li>uploads/submissions/</li>
                </ul>
                <p style="margin-top: 0.5rem;"><strong>Keep the folders, just delete the files inside!</strong></p>
            </div>
            
            <form method="POST" onsubmit="return confirm('Are you absolutely sure you want to clean up all data? This cannot be undone!');">
                <div class="actions">
                    <button type="submit" name="confirm_cleanup" class="btn btn-danger">⚠️ Yes, Clean Up All Data</button>
                    <a href="index.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
            <?php
        }
        ?>
    </div>
</body>
</html>
