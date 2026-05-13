<?php

require_once __DIR__ . '/../models/Notification.php';

class NotificationController
{
    // AJAX CHECK – vraća prvu nepročitanu obavijest
    public function check()
    {
        if (!isset($_SESSION['SIFRAKOR'])) {
            echo json_encode(['new' => false]);
            return;
        }

        $sifraKor = $_SESSION['SIFRAKOR'];

        $notif = Notification::getFirstUnread($sifraKor);

        if ($notif) {
            echo json_encode([
                'new'  => true,
                'id'   => $notif['idp'],
                'text' => $notif['tekst']
            ]);
        } else {
            echo json_encode(['new' => false]);
        }
    }

    // Označi obavijest kao pročitanu
    public function markRead()
    {
        if (!isset($_GET['id'])) {
            return;
        }

        $id = (int)$_GET['id'];
        Notification::markRead($id);

        echo json_encode(['success' => true]);
    }
}
