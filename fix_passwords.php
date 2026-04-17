<?php
/**
 * Password Fix Script
 * Run this file to update all passwords to match the documentation
 * URL: http://localhost/welding-operations/fix_passwords.php
 */

require_once 'includes/config.php';

echo "<h2>Password Fix Script</h2>";

try {
    $pdo = getDBConnection();
    
    // Passwords to set
    $passwords = [
        'admin' => 'admin123',
        'supervisor1' => 'supervisor123',
        'supervisor2' => 'supervisor123',
        'worker1' => 'worker123',
        'worker2' => 'worker123',
        'worker3' => 'worker123',
        'worker4' => 'worker123'
    ];
    
    $updated = 0;
    
    foreach ($passwords as $username => $password) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ?");
        $stmt->execute([$hash, $username]);
        
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✓ Updated password for <strong>$username</strong> to '$password'</p>";
            $updated++;
        } else {
            echo "<p style='color: orange;'>⚠ User <strong>$username</strong> not found or already updated</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>Summary</h3>";
    echo "<p>Total users updated: <strong>$updated</strong></p>";
    echo "<p style='color: green;'><strong>Passwords have been fixed! You can now login with the documented credentials.</strong></p>";
    echo "<p><a href='login.php' style='padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px;'>Go to Login Page</a></p>";
    
    // Delete this file for security
    echo "<hr>";
    echo "<p><strong>Security Note:</strong> Please delete this file (fix_passwords.php) after running it.</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>
