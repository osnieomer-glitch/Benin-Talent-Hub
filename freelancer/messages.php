<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn() || !isFreelancer()) {
    redirect('../auth/login.php');
}

$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];

// Récupérer le contact sélectionné
$selected_user = $_GET['user'] ?? null;

// Récupérer les conversations
$stmt = $conn->prepare("
    SELECT DISTINCT 
        CASE 
            WHEN m.sender_id = ? THEN m.receiver_id 
            ELSE m.sender_id 
        END as contact_id,
        u.full_name, u.profile_photo, u.user_type,
        (SELECT message FROM messages 
         WHERE (sender_id = contact_id AND receiver_id = ?) 
            OR (sender_id = ? AND receiver_id = contact_id)
         ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages 
         WHERE (sender_id = contact_id AND receiver_id = ?) 
            OR (sender_id = ? AND receiver_id = contact_id)
         ORDER BY created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages 
         WHERE sender_id = contact_id AND receiver_id = ? AND is_read = 0) as unread_count
    FROM messages m
    JOIN users u ON u.id = CASE 
        WHEN m.sender_id = ? THEN m.receiver_id 
        ELSE m.sender_id 
    END
    WHERE m.sender_id = ? OR m.receiver_id = ?
    ORDER BY last_message_time DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Messages de la conversation sélectionnée
$messages = [];
$contact_info = null;

if ($selected_user) {
    // Marquer comme lu
    $stmt = $conn->prepare("UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
    $stmt->execute([$selected_user, $user_id]);
    
    // Récupérer les infos du contact
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$selected_user]);
    $contact_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les messages
    $stmt = $conn->prepare("
        SELECT m.*, u.full_name, u.profile_photo
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$user_id, $selected_user, $selected_user, $user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Traitement de l'envoi de message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'];
    $message = sanitize($_POST['message']);
    $project_id = $_POST['project_id'] ?? null;
    
    $stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, project_id, message) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$user_id, $receiver_id, $project_id, $message])) {
        // Notifier le destinataire
        sendNotification($conn, $receiver_id, "Nouveau message", "Vous avez reçu un nouveau message", "info");
        header("Location: messages.php?user=" . $receiver_id);
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Freelance Bénin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .chat-container {
            height: calc(100vh - 250px);
            overflow-y: auto;
        }
        .message-bubble {
            max-width: 70%;
            padding: 10px 15px;
            border-radius: 15px;
            margin-bottom: 10px;
        }
        .message-sent {
            background: #28a745;
            color: white;
            margin-left: auto;
        }
        .message-received {
            background: #f1f3f5;
            margin-right: auto;
        }
        .conversation-item {
            cursor: pointer;
            transition: background 0.3s;
        }
        .conversation-item:hover {
            background: #f8f9fa;
        }
        .conversation-item.active {
            background: #e7f3ff;
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <?php include 'includes/sidebar.php'; ?>

        <div class="flex-grow-1">
            <?php include 'includes/navbar.php'; ?>

            <div class="container-fluid p-0">
                <div class="row g-0" style="height: calc(100vh - 60px);">
                    <!-- Conversations List -->
                    <div class="col-md-4 border-end">
                        <div class="p-3 border-bottom bg-white">
                            <h5 class="mb-0">Messages</h5>
                        </div>
                        <div class="message-list" style="height: calc(100vh - 120px); overflow-y: auto;">
                            <?php if (!empty($conversations)): ?>
                                <?php foreach ($conversations as $conv): ?>
                                <div class="conversation-item p-3 border-bottom <?php echo $selected_user == $conv['contact_id'] ? 'active' : ''; ?>"
                                     onclick="window.location.href='messages.php?user=<?php echo $conv['contact_id']; ?>'">
                                    <div class="d-flex align-items-start">
                                        <div class="position-relative">
                                            <img src="<?php echo $conv['profile_photo'] ? '../uploads/profiles/'.$conv['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                 class="rounded-circle me-3" width="50" height="50" alt="">
                                            <?php if ($conv['unread_count'] > 0): ?>
                                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                                                <?php echo $conv['unread_count']; ?>
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between">
                                                <h6 class="mb-1">
                                                    <?php echo $conv['full_name']; ?>
                                                    <span class="badge bg-<?php echo $conv['user_type'] === 'client' ? 'info' : 'success'; ?> ms-1">
                                                        <?php echo ucfirst($conv['user_type']); ?>
                                                    </span>
                                                </h6>
                                                <small class="text-muted"><?php echo timeAgo($conv['last_message_time']); ?></small>
                                            </div>
                                            <p class="text-muted small mb-0">
                                                <?php echo substr($conv['last_message'], 0, 50); ?>...
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-5">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">Aucune conversation</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Chat Area -->
                    <div class="col-md-8">
                        <?php if ($selected_user && $contact_info): ?>
                            <!-- Chat Header -->
                            <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center">
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo $contact_info['profile_photo'] ? '../uploads/profiles/'.$contact_info['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                         class="rounded-circle me-3" width="40" height="40" alt="">
                                    <div>
                                        <h6 class="mb-0"><?php echo $contact_info['full_name']; ?></h6>
                                        <small class="text-muted"><?php echo ucfirst($contact_info['user_type']); ?></small>
                                    </div>
                                </div>
                                <div>
                                    <?php if ($contact_info['user_type'] === 'client'): ?>
                                        <span class="text-muted small">Client</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Messages -->
                            <div class="chat-container p-4 bg-light">
                                <?php foreach ($messages as $msg): ?>
                                    <div class="d-flex mb-3 <?php echo $msg['sender_id'] == $user_id ? 'justify-content-end' : ''; ?>">
                                        <?php if ($msg['sender_id'] != $user_id): ?>
                                            <img src="<?php echo $msg['profile_photo'] ? '../uploads/profiles/'.$msg['profile_photo'] : '../assets/img/default-avatar.png'; ?>" 
                                                 class="rounded-circle me-2" width="30" height="30" alt="">
                                        <?php endif; ?>
                                        
                                        <div class="message-bubble <?php echo $msg['sender_id'] == $user_id ? 'message-sent' : 'message-received'; ?>">
                                            <p class="mb-1"><?php echo nl2br($msg['message']); ?></p>
                                            <small class="<?php echo $msg['sender_id'] == $user_id ? 'text-white-50' : 'text-muted'; ?>">
                                                <?php echo date('H:i', strtotime($msg['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Message Input -->
                            <div class="p-3 border-top bg-white">
                                <form method="POST" class="d-flex gap-2">
                                    <input type="hidden" name="receiver_id" value="<?php echo $selected_user; ?>">
                                    <input type="text" name="message" class="form-control" 
                                           placeholder="Écrivez votre message..." required autofocus>
                                    <button type="submit" name="send_message" class="btn btn-success">
                                        <i class="fas fa-paper-plane"></i>
                                    </button>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center h-100">
                                <div class="text-center">
                                    <i class="fas fa-comments fa-4x text-muted mb-3"></i>
                                    <h5>Sélectionnez une conversation</h5>
                                    <p class="text-muted">Choisissez un contact pour commencer à discuter</p>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-scroll to bottom
        const chatContainer = document.querySelector('.chat-container');
        if (chatContainer) {
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }

        // Auto-refresh messages every 10 seconds
        setInterval(() => {
            const urlParams = new URLSearchParams(window.location.search);
            const userId = urlParams.get('user');
            if (userId) {
                location.reload();
            }
        }, 10000);
    </script>
</body>
</html>