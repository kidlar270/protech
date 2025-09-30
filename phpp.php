<?php
// =================================================================
// Protech Billing API Backend (api.php)
// Handles Admin Login and Data Retrieval using prepared statements.
// =================================================================

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // IMPORTANT: Adjust this for production security!
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests for CORS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// --- 1. Database Configuration ---
$db_host = 'localhost';
$db_user = 'root'; // !! CHANGE THIS IN PRODUCTION !!
$db_pass = 'password'; // !! CHANGE THIS IN PRODUCTION !!
$db_name = 'protech_billing_db';

// Create database connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed: ' . $conn->connect_error]);
    exit();
}

// --- 2. Input Handling ---
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$data = [];

// Read incoming JSON data for POST requests
if ($method === 'POST') {
    $json_data = file_get_contents("php://input");
    $data = json_decode($json_data, true);
    if ($data === null) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid JSON input.']);
        $conn->close();
        exit();
    }
}

// --- 3. API Logic (Router) ---
switch ($action) {
    case 'login':
        handleAdminLogin($conn, $data);
        break;
    case 'getUsers':
        handleGetRegisteredUsers($conn);
        break;
    case 'createUser':
        handleCreateNewUser($conn, $data);
        break;
    default:
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Invalid API action.']);
        break;
}

$conn->close();


// --- 4. API Functions ---

/**
 * Handles administrative login by checking the admins table.
 * NOTE: This is a placeholder; you MUST implement proper password hashing (e.g., password_verify) in production.
 */
function handleAdminLogin($conn, $data) {
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';

    // Simulate login for 'Protech' / 'Pro' (using the specific hash from the SQL file)
    $stmt = $conn->prepare("SELECT password_hash FROM admins WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        $stored_hash = $row['password_hash'];

        // DANGER: NEVER use hardcoded checks in production. 
        // Use password_verify($password, $stored_hash) here!
        // We use the specific placeholder hash here for demo consistency.
        $demo_hash = '$2a$10$T1K7.gJbXyN3hGZ5vC.Q.u.kS7d0l1u.d.D/0JvN7f.L8K'; // Hash for 'Pro'

        if ($stored_hash === $demo_hash) { 
            // In a real system, update last_login and generate a JWT/session token
            $log_action = "Admin user {$username} successfully logged in.";
            logSystemAction($conn, $username, $log_action);
            echo json_encode(['status' => 'success', 'message' => 'Login successful', 'token' => 'mock_jwt_token']);
            return;
        }
    }

    $log_action = "Failed login attempt for user {$username}.";
    logSystemAction($conn, $username, $log_action, 'WARN');
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Invalid credentials.']);
}

/**
 * Retrieves all registered users along with their package names.
 */
function handleGetRegisteredUsers($conn) {
    $query = "
        SELECT u.user_id, u.username, u.email, u.status, u.service_type, p.name AS package_name
        FROM users u
        JOIN packages p ON u.package_id = p.package_id
        ORDER BY u.created_at DESC
    ";
    
    $result = $conn->query($query);
    $users = [];
    
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        echo json_encode(['status' => 'success', 'data' => $users]);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to retrieve users.']);
    }
}

/**
 * Creates a new user entry in the 'users' table.
 */
function handleCreateNewUser($conn, $data) {
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? 'default_pw';
    $email = $data['email'] ?? NULL;
    $service_type = $data['service_type'] ?? '';
    $package_id = $data['package_id'] ?? '';
    $admin_user = 'Protech'; // Placeholder for authenticated admin

    if (empty($username) || empty($service_type) || empty($package_id)) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
        return;
    }

    $status = 'Active';
    
    $stmt = $conn->prepare("INSERT INTO users (username, password_placeholder, email, status, package_id, service_type) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $username, $password, $email, $status, $package_id, $service_type);

    if ($stmt->execute()) {
        $log_action = "Created new {$service_type} user: {$username} with package ID {$package_id}.";
        logSystemAction($conn, $admin_user, $log_action);
        echo json_encode(['status' => 'success', 'message' => 'User created successfully', 'user_id' => $conn->insert_id]);
    } else {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Failed to create user: ' . $conn->error]);
    }
}

/**
 * Utility function to log actions to the system_logs table.
 */
function logSystemAction($conn, $admin_username, $action, $severity = 'INFO') {
    // Note: Using a separate connection/prepared statement for the log to avoid interference
    $log_stmt = $conn->prepare("INSERT INTO system_logs (admin_username, action_performed, severity) VALUES (?, ?, ?)");
    $log_stmt->bind_param("sss", $admin_username, $action, $severity);
    $log_stmt->execute();
    // Do not return success/fail message, just log it.
}
?>
