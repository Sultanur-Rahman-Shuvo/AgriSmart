<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../includes/functions.php";

// Check if user is authenticated
if(!isset($_SESSION['user_id'])){
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';
$sender_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Only farmer and expert can chat
if(!in_array($user_role, ['farmer', 'expert'])){
    http_response_code(403);
    echo json_encode(['error' => 'Only farmers and experts can chat']);
    exit;
}

header('Content-Type: application/json');

if($action === 'send_message'){
    $receiver_id = intval($_POST['receiver_id'] ?? 0);
    $message = trim($_POST['message'] ?? '');
    
    if(!$receiver_id || empty($message)){
        echo json_encode(['error' => 'Invalid input']);
        exit;
    }
    
    // Verify receiver exists and is farmer or expert
    $receiver = $conn->query("SELECT id, role FROM users WHERE id=$receiver_id")->fetch_assoc();
    if(!$receiver || !in_array($receiver['role'], ['farmer', 'expert'])){
        echo json_encode(['error' => 'Invalid receiver']);
        exit;
    }
    
    // Prevent sending to same role (farmer to farmer or expert to expert)
    if($user_role === $receiver['role']){
        echo json_encode(['error' => 'Can only chat with different roles']);
        exit;
    }
    
    $stmt = $conn->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("iis", $sender_id, $receiver_id, $message);
    
    if($stmt->execute()){
        log_activity('Message Sent', 'Chat', "Sent message to user ID: $receiver_id");
        echo json_encode(['success' => true, 'id' => $conn->insert_id]);
    } else {
        echo json_encode(['error' => 'Failed to send message']);
    }
    $stmt->close();
}

else if($action === 'get_messages'){
    $receiver_id = intval($_GET['receiver_id'] ?? 0);
    $last_id = intval($_GET['last_id'] ?? 0);
    
    if(!$receiver_id){
        echo json_encode(['error' => 'Invalid receiver']);
        exit;
    }
    
    // Get messages between sender and receiver (both directions)
    $query = "SELECT * FROM chat_messages 
              WHERE ((sender_id=$sender_id AND receiver_id=$receiver_id) 
                     OR (sender_id=$receiver_id AND receiver_id=$sender_id))
              AND id > $last_id
              ORDER BY created_at ASC LIMIT 50";
    
    $result = $conn->query($query);
    $messages = [];
    
    while($msg = $result->fetch_assoc()){
        $messages[] = [
            'id' => $msg['id'],
            'sender_id' => $msg['sender_id'],
            'message' => e($msg['message']),
            'created_at' => $msg['created_at'],
            'edited_at' => $msg['edited_at'],
            'is_own' => $msg['sender_id'] == $sender_id
        ];
    }
    
    // Mark messages as read
    $conn->query("UPDATE chat_messages SET is_read=1 
                 WHERE receiver_id=$sender_id AND sender_id=$receiver_id AND is_read=0");
    
    echo json_encode(['messages' => $messages]);
}

else if($action === 'edit_message'){
    $message_id = intval($_POST['message_id'] ?? 0);
    $new_message = trim($_POST['message'] ?? '');
    
    if(!$message_id || empty($new_message)){
        echo json_encode(['error' => 'Invalid input']);
        exit;
    }
    
    // Verify message belongs to user
    $msg_check = $conn->query("SELECT sender_id FROM chat_messages WHERE id=$message_id")->fetch_assoc();
    if(!$msg_check || $msg_check['sender_id'] != $sender_id){
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE chat_messages SET message=?, edited_at=NOW() WHERE id=?");
    $stmt->bind_param("si", $new_message, $message_id);
    
    if($stmt->execute()){
        log_activity('Message Edited', 'Chat', "Edited message ID: $message_id");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Failed to edit message']);
    }
    $stmt->close();
}

else if($action === 'delete_message'){
    $message_id = intval($_POST['message_id'] ?? 0);
    
    if(!$message_id){
        echo json_encode(['error' => 'Invalid input']);
        exit;
    }
    
    // Verify message belongs to user
    $msg_check = $conn->query("SELECT sender_id FROM chat_messages WHERE id=$message_id")->fetch_assoc();
    if(!$msg_check || $msg_check['sender_id'] != $sender_id){
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    
    if($conn->query("DELETE FROM chat_messages WHERE id=$message_id")){
        log_activity('Message Deleted', 'Chat', "Deleted message ID: $message_id");
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['error' => 'Failed to delete message']);
    }
}

else if($action === 'get_conversations'){
    // Get list of people user can chat with (with last message preview)
    $opposite_role = ($user_role === 'farmer') ? 'expert' : 'farmer';
    
    $query = "SELECT DISTINCT 
                u.id, u.name, u.role, u.profile_photo,
                (SELECT message FROM chat_messages 
                 WHERE ((sender_id=$sender_id AND receiver_id=u.id) 
                        OR (sender_id=u.id AND receiver_id=$sender_id))
                 ORDER BY created_at DESC LIMIT 1) as last_message,
                (SELECT created_at FROM chat_messages 
                 WHERE ((sender_id=$sender_id AND receiver_id=u.id) 
                        OR (sender_id=u.id AND receiver_id=$sender_id))
                 ORDER BY created_at DESC LIMIT 1) as last_message_time,
                (SELECT COUNT(*) FROM chat_messages 
                 WHERE sender_id=u.id AND receiver_id=$sender_id AND is_read=0) as unread_count
              FROM users u
              WHERE u.role='$opposite_role' AND u.status='approved'
              ORDER BY last_message_time DESC";
    
    $result = $conn->query($query);
    $conversations = [];
    
    while($conv = $result->fetch_assoc()){
        $conversations[] = [
            'id' => $conv['id'],
            'name' => e($conv['name']),
            'role' => $conv['role'],
            'photo' => $conv['profile_photo'],
            'last_message' => $conv['last_message'] ? e(substr($conv['last_message'], 0, 50)) : 'No messages yet',
            'last_message_time' => $conv['last_message_time'],
            'unread_count' => intval($conv['unread_count'])
        ];
    }
    
    echo json_encode(['conversations' => $conversations]);
}

else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
}
?>
