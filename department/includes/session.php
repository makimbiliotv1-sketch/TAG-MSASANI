<?php
/**
 * Department Session Management
 * Uses the same session as the main app (church_cms_session)
 * so a single login works for both admin and department.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_name('church_cms_session');
    session_start();
}

/**
 * Check if department head is authenticated
 * 
 * @return bool True if authenticated
 */
function isDepartmentLoggedIn() {
    return isset($_SESSION['department_id']) && !empty($_SESSION['department_id']);
}

/**
 * Get current logged-in department ID
 * 
 * @return int|null Department ID or null if not logged in
 */
function getCurrentDepartmentId() {
    return $_SESSION['department_id'] ?? null;
}

/**
 * Get current department head name
 * 
 * @return string|null Head name or null if not logged in
 */
function getCurrentHeadName() {
    return $_SESSION['head_name'] ?? $_SESSION['department_name'] ?? null;
}

/**
 * Get current department head email
 * 
 * @return string|null Head email or null if not logged in
 */
function getCurrentHeadEmail() {
    return $_SESSION['head_email'] ?? null;
}

/**
 * Set department session after successful login
 * 
 * @param int $departmentId
 * @param string $headName
 * @param string $headEmail
 * @return void
 */
function setDepartmentSession($departmentId, $headName, $headEmail) {
    // Regenerate session ID to prevent fixation attacks
    session_regenerate_id(true);
    
    $_SESSION['department_id'] = (int)$departmentId;
    $_SESSION['head_name'] = trim($headName);
    $_SESSION['head_email'] = trim($headEmail);
}

/**
 * Destroy department session (logout)
 * 
 * @return void
 */
function destroyDepartmentSession() {
    $_SESSION = [];
    
    // Delete session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    
    session_destroy();
}
