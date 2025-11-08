<?php
// public/index.php

// Headers CORS
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../src/Controllers/NotificationController.php';

// Autoload des classes
spl_autoload_register(function ($class) {
    $paths = [
        __DIR__ . '/../src/Controllers/',
        __DIR__ . '/../src/Models/',
        __DIR__ . '/../src/Middleware/',
        __DIR__ . '/../src/Services/',
        __DIR__ . '/../src/Utils/',
        
    ];
    
    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// Récupérer la méthode HTTP et l'URI
$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');

// Router simple
$routes = explode('/', $uri);

// API base path
if ($routes[0] !== 'api') {
    Response::error("Route non trouvée", 404);
}

// Retirer 'api' du chemin
array_shift($routes);

// Routes d'authentification
if ($routes[0] === 'auth') {
    $authController = new AuthController();
    
    switch ($routes[1] ?? '') {
        case 'register':
            if ($method === 'POST') {
                $authController->register();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'login':
            if ($method === 'POST') {
                $authController->login();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        default:
            Response::error("Route non trouvée", 404);
    }
    exit;
}


// Routes de likes
if ($routes[0] === 'likes') {
    $likeController = new LikeController();
    
    if (isset($routes[1]) && is_numeric($routes[1])) {
        $imageId = $routes[1];
        
        if ($method === 'POST') {
            // Toggle like
            $likeController->toggleLike($imageId);
        } elseif ($method === 'GET') {
            // Get likes
            $likeController->getLikes($imageId);
        } else {
            Response::error("Méthode non autorisée", 405);
        }
    } else {
        Response::error("Route non trouvée", 404);
    }
    exit;
}

// Routes d'images
if ($routes[0] === 'images') {
    $imageController = new ImageController();
    
    switch ($routes[1] ?? '') {
        case '':
            if ($method === 'GET') {
                $imageController->getMyImages();
            } elseif ($method === 'POST') {
                $imageController->create();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'public':
            if ($method === 'GET') {
                $imageController->getPublicImages();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        default:
            // Routes avec ID (ex: /images/123)
            if (is_numeric($routes[1])) {
                $imageId = $routes[1];
                
                if ($method === 'GET') {
                    $imageController->getById($imageId);
                } elseif ($method === 'DELETE') {
                    $imageController->delete($imageId);
                } else {
                    Response::error("Méthode non autorisée", 405);
                }
            } else {
                Response::error("Route non trouvée", 404);
            }
    }
    exit;
}

// Routes audio
if ($routes[0] === 'audio') {
    $audioController = new AudioController();
    
    switch ($routes[1] ?? '') {
        case 'upload':
            if ($method === 'POST') {
                $audioController->upload();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'delete':
            if ($method === 'DELETE') {
                $audioController->delete();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'my-audios':
            if ($method === 'GET') {
                $audioController->getMyAudios();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        default:
            Response::error("Route non trouvée", 404);
    }
    exit;
}


// Routes de commentaires
if ($routes[0] === 'comments') {
    $commentController = new CommentController();
    
    if (isset($routes[1])) {
        if ($routes[1] === 'image' && isset($routes[2]) && is_numeric($routes[2])) {
            // GET /api/comments/image/123 - Récupérer les commentaires d'une image
            $imageId = $routes[2];
            
            if ($method === 'GET') {
                $commentController->getByImage($imageId);
            } elseif ($method === 'POST') {
                // POST /api/comments/image/123 - Ajouter un commentaire
                $commentController->create($imageId);
            } else {
                Response::error("Méthode non autorisée", 405);
            }
        } elseif (is_numeric($routes[1])) {
            // DELETE /api/comments/123 - Supprimer un commentaire
            $commentId = $routes[1];
            
            if ($method === 'DELETE') {
                $commentController->delete($commentId);
            } else {
                Response::error("Méthode non autorisée", 405);
            }
        } else {
            Response::error("Route non trouvée", 404);
        }
    } else {
        Response::error("Route non trouvée", 404);
    }
    exit;
}


// Routes d'amis
if ($routes[0] === 'friends') {
    $friendshipController = new FriendshipController();
    
    switch ($routes[1] ?? '') {
        case '':
            // GET /api/friends - Liste des amis
            if ($method === 'GET') {
                $friendshipController->getFriends();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'requests':
            // GET /api/friends/requests - Demandes reçues
            if ($method === 'GET') {
                $friendshipController->getPendingRequests();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'sent':
            // GET /api/friends/sent - Demandes envoyées
            if ($method === 'GET') {
                $friendshipController->getSentRequests();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'search':
            // POST /api/friends/search - Rechercher des utilisateurs
            if ($method === 'POST') {
                $friendshipController->searchUsers();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'send':
            // POST /api/friends/send/123 - Envoyer demande
            if (isset($routes[2]) && is_numeric($routes[2])) {
                if ($method === 'POST') {
                    $friendshipController->sendRequest($routes[2]);
                } else {
                    Response::error("Méthode non autorisée", 405);
                }
            } else {
                Response::error("ID utilisateur requis", 400);
            }
            break;
            
        case 'accept':
            // POST /api/friends/accept/123 - Accepter demande
            if (isset($routes[2]) && is_numeric($routes[2])) {
                if ($method === 'POST') {
                    $friendshipController->acceptRequest($routes[2]);
                } else {
                    Response::error("Méthode non autorisée", 405);
                }
            } else {
                Response::error("ID utilisateur requis", 400);
            }
            break;
            
        case 'reject':
            // POST /api/friends/reject/123 - Refuser demande
            if (isset($routes[2]) && is_numeric($routes[2])) {
                if ($method === 'POST') {
                    $friendshipController->rejectRequest($routes[2]);
                } else {
                    Response::error("Méthode non autorisée", 405);
                }
            } else {
                Response::error("ID utilisateur requis", 400);
            }
            break;
            
        case 'remove':
            // DELETE /api/friends/remove/123 - Retirer un ami
            if (isset($routes[2]) && is_numeric($routes[2])) {
                if ($method === 'DELETE') {
                    $friendshipController->removeFriend($routes[2]);
                } else {
                    Response::error("Méthode non autorisée", 405);
                }
            } else {
                Response::error("ID utilisateur requis", 400);
            }
            break;
            
        default:
            Response::error("Route non trouvée", 404);
    }
    exit;
}

// Routes de messages
if ($routes[0] === 'messages') {
    $messageController = new MessageController();
    
    switch ($routes[1] ?? '') {
        case '':
            // GET /api/messages - Liste des conversations
            if ($method === 'GET') {
                $messageController->getConversations();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'send':
            // POST /api/messages/send - Envoyer un message
            if ($method === 'POST') {
                $messageController->send();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'unread':
            // GET /api/messages/unread - Compter les non lus
            if ($method === 'GET') {
                $messageController->countUnread();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'conversation':
            // GET /api/messages/conversation/123 - Messages avec un contact
            if (isset($routes[2]) && is_numeric($routes[2])) {
                if ($method === 'GET') {
                    $messageController->getMessages($routes[2]);
                } else {
                    Response::error("Méthode non autorisée", 405);
                }
            } else {
                Response::error("ID contact requis", 400);
            }
            break;
            
        default:
            // DELETE /api/messages/123 - Supprimer un message
            if (is_numeric($routes[1])) {
                if ($method === 'DELETE') {
                    $messageController->delete($routes[1]);
                } else {
                    Response::error("Méthode non autorisée", 405);
                }
            } else {
                Response::error("Route non trouvée", 404);
            }
    }
    exit;
}

// Routes de stories
if ($routes[0] === 'stories') {
    $storyController = new StoryController();
    
    switch ($routes[1] ?? '') {
        case '':
            // GET /api/stories - Toutes les stories des amis
            if ($method === 'GET') {
                $storyController->getAllStories($_REQUEST);
            } elseif ($method === 'POST') {
                // POST /api/stories - Créer une story
                $storyController->createStory($_REQUEST);
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'my':
            // GET /api/stories/my - Mes stories
            if ($method === 'GET') {
                $storyController->getMyStories($_REQUEST);
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        default:
            // Opérations sur une story spécifique
            if (is_numeric($routes[1])) {
                $storyId = $routes[1];
                
                if (isset($routes[2]) && $routes[2] === 'view') {
                    // POST /api/stories/123/view - Marquer comme vue
                    if ($method === 'POST') {
                        $_REQUEST['story_id'] = $storyId;
                        $storyController->markAsViewed($_REQUEST);
                    } else {
                        Response::error("Méthode non autorisée", 405);
                    }
                } else {
                    // DELETE /api/stories/123 - Supprimer
                    if ($method === 'DELETE') {
                        $_REQUEST['story_id'] = $storyId;
                        $storyController->deleteStory($_REQUEST);
                    } else {
                        Response::error("Méthode non autorisée", 405);
                    }
                }
            } else {
                Response::error("Route non trouvée", 404);
            }
    }
    exit;
}

// Routes de notifications
if ($routes[0] === 'notifications') {
    $notificationController = new NotificationController();
    
    switch ($routes[1] ?? '') {
        case '':
            // GET /api/notifications - Liste des notifications
            if ($method === 'GET') {
                $notificationController->getNotifications();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'unread':
            // GET /api/notifications/unread - Compter les non lues
            if ($method === 'GET') {
                $notificationController->countUnread();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'mark-all-read':
            // PUT /api/notifications/mark-all-read - Tout marquer comme lu
            if ($method === 'PUT') {
                $notificationController->markAllAsRead();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        case 'delete-read':
            // DELETE /api/notifications/delete-read - Supprimer les lues
            if ($method === 'DELETE') {
                $notificationController->deleteAllRead();
            } else {
                Response::error("Méthode non autorisée", 405);
            }
            break;
            
        default:
            // Opérations sur une notification spécifique
            if (is_numeric($routes[1])) {
                $notificationId = $routes[1];
                
                if (isset($routes[2])) {
                    switch ($routes[2]) {
                        case 'read':
                            // PUT /api/notifications/123/read - Marquer comme lu
                            if ($method === 'PUT') {
                                $notificationController->markAsRead($notificationId);
                            } else {
                                Response::error("Méthode non autorisée", 405);
                            }
                            break;
                            
                        default:
                            Response::error("Route non trouvée", 404);
                    }
                } else {
                    // DELETE /api/notifications/123 - Supprimer
                    if ($method === 'DELETE') {
                        $notificationController->deleteNotification($notificationId);
                    } else {
                        Response::error("Méthode non autorisée", 405);
                    }
                }
            } else {
                Response::error("Route non trouvée", 404);
            }
    }
    exit;
}


// Si aucune route ne correspond
Response::error("Route non trouvée", 404);
?>