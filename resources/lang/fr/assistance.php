<?php

return [

    'navigation' => [
        'group' => 'Assistance',
    ],

    'status' => [
        'open' => 'Ouvert',
        'pending' => 'En attente',
        'awaiting_customer' => 'En attente client',
        'closed' => 'Fermé',
    ],

    'tags' => [
        'evolution' => 'Évolution',
        'improvement' => 'Amélioration',
        'bug' => 'Anomalie',
        'discussion' => 'Discussion',
        'review' => 'Relecture',
    ],

    'resources' => [
        'tickets' => [
            'navigation' => 'Tickets',
            'label' => 'ticket',
            'plural' => 'tickets',
            'context' => 'Contexte technique',
        ],
        'faq_categories' => [
            'navigation' => 'FAQ interne — catégories',
            'label' => 'catégorie FAQ interne',
            'plural' => 'catégories FAQ interne',
        ],
        'faq_items' => [
            'navigation' => 'FAQ interne',
            'label' => 'question FAQ interne',
            'plural' => 'FAQ interne',
        ],
        'release_notes' => [
            'navigation' => 'Nouveautés',
            'label' => 'nouveauté',
            'plural' => 'nouveautés',
        ],
    ],

    'fields' => [
        'title' => 'Titre',
        'description' => 'Description',
        'attachment' => 'Pièce jointe',
        'message' => 'Message',
        'status' => 'Statut',
        'creator' => 'Créateur',
        'assignee' => 'Assigné',
        'page_url' => 'URL',
        'user_agent' => 'Navigateur',
        'app_version' => 'Version app',
        'created_at' => 'Créé le',
        'updated_at' => 'Activité',
        'category' => 'Catégorie',
        'question' => 'Question',
        'answer' => 'Réponse',
        'media' => 'Images / vidéos',
        'sort' => 'Ordre',
        'is_published' => 'Publié',
        'published_at' => 'Date de publication',
        'name' => 'Nom',
        'slug' => 'Slug',
        'parent' => 'Catégorie parente',
        'questions' => 'Questions',
        'content' => 'Contenu',
        'tags' => 'Tags',
    ],

    'actions' => [
        'send' => 'Envoyer',
        'close' => 'Fermer',
        'change_status' => 'Changer le statut',
        'bulk_change_status' => 'Changer le statut',
        'assign' => 'Assigner',
        'create_faq' => 'Créer une FAQ',
        'edit_tags' => 'Tags',
        'bulk_add_tags' => 'Ajouter des tags',
        'quote' => 'Citer et répondre',
        'edit_message' => 'Modifier',
        'delete_message' => 'Supprimer',
        'cancel_quote' => 'Annuler la citation',
    ],

    'notifications' => [
        'status_updated' => 'Statut mis à jour',
        'statuses_updated' => '{0} Aucun statut modifié|{1} Statut mis à jour pour :count ticket|[2,*] Statut mis à jour pour :count tickets',
        'assigned' => 'Assignation enregistrée',
        'faq_created' => 'FAQ créée',
        'empty_message' => 'Message vide',
        'message_sent' => 'Message envoyé',
        'tags_updated' => 'Tags mis à jour',
        'message_updated' => 'Message modifié',
        'message_deleted' => 'Message supprimé',
    ],

    'thread' => [
        'conversation' => 'Conversation',
        'empty' => 'Aucun message pour l’instant.',
        'reply' => 'Répondre',
        'internal_badge' => 'Note interne',
        'internal_toggle' => 'Note interne (visible des agents uniquement, non envoyée par e-mail)',
        'open_full' => 'Ouvrir le ticket complet',
        'edited' => 'modifié',
        'replying_to' => 'En réponse à :name',
        'delete_confirm' => 'Supprimer définitivement ce message et ses pièces jointes ?',
    ],

    'attachment' => [
        'download' => 'Télécharger :name',
        'no_video' => 'Votre navigateur ne lit pas cette vidéo.',
    ],

    'errors' => [
        'file_too_large' => 'Le fichier dépasse la limite de :max Mo.',
        'file_type' => 'Ce type de fichier n’est pas accepté.',
        'upload_reference' => 'Le téléversement a échoué (référence invalide).',
    ],

    'unread' => [
        'title' => 'Assistance — nouvelles réponses',
        'open' => 'Ouvrir le ticket',
        'count' => '{1} :count réponse Assistance|[2,*] :count réponses Assistance',
        'indicator' => 'Nouvelle réponse non lue',
        'tabs' => [
            'all' => 'Tous',
            'unread' => 'Non lus',
        ],
    ],

    'purged' => '{0} Aucune pièce jointe purgée.|{1} :count pièce jointe purgée.|[2,*] :count pièces jointes purgées.',

    'mail' => [
        'open' => 'Ouvrir le ticket',
        'page' => 'Page : :url',
        'created' => [
            'subject' => 'Nouveau ticket Assistance — :title',
            'title' => 'Nouveau ticket Assistance',
            'body' => 'Un nouveau ticket a été ouvert : **:title** par :creator.',
        ],
        'message' => [
            'subject' => 'Nouveau message — :title',
            'title' => 'Nouveau message',
            'body' => 'Nouveau message sur le ticket **:title** :',
        ],
        'status' => [
            'subject' => 'Statut mis à jour — :title',
            'title' => 'Statut du ticket mis à jour',
            'body' => 'Le statut du ticket **:title** est passé de « :from » à « :to ».',
        ],
    ],

    'hub' => [
        'kicker' => 'Aide :brand',
        'headline' => 'Comment pouvons-nous vous aider ?',
        'fab_open' => 'Aide :brand',
        'fab_expand' => 'Agrandir l’aide :brand',
        'fab_collapse' => 'Réduire l’aide :brand',
        'minimize' => 'Réduire',
        'close' => 'Fermer',
        'back' => '← Retour',
        'stop' => 'Arrêter',
        'stop_recording' => 'Arrêter l’enregistrement',
        'uploading' => 'Téléversement…',
        'draft_badge' => 'Ticket en cours de création',
        'recording_badge' => 'Enregistrement en cours',
        'home' => [
            'faq' => 'FAQ',
            'faq_subtitle' => 'Questions fréquentes',
            'help_center' => 'Centre d’aide & documentation',
            'help_center_subtitle' => 'Ouvrir la documentation',
            'news' => 'Nouveautés',
            'news_subtitle' => 'Dernières mises à jour',
            'contact' => 'Contacter le support',
            'contact_subtitle' => 'Créer ou suivre un ticket',
        ],
        'faq' => [
            'search' => 'Rechercher dans la FAQ…',
            'results' => 'Résultats',
            'no_results' => 'Aucune question ne correspond.',
            'categories' => 'Catégories',
            'categories_back' => '← Catégories',
            'empty_category' => 'Aucune entrée dans cette catégorie.',
            'empty' => 'La FAQ est vide pour le moment.',
        ],
        'news' => [
            'empty' => 'Aucune nouveauté publiée pour le moment.',
        ],
        'tickets' => [
            'new' => 'Nouveau ticket',
            'empty' => 'Aucun ticket pour l’instant.',
        ],
        'create' => [
            'title' => 'Titre',
            'mode' => 'Mode',
            'description' => 'Description',
            'optional' => 'optionnel',
            'file' => 'Fichier (max :max Mo)',
            'recording' => 'Enregistrement (max :duration)',
            'start' => 'Démarrer',
            'start_hidden' => 'Démarrer et masquer le panneau',
            'restart' => 'Recommencer',
            'submit' => 'Envoyer le ticket',
        ],
        'modes' => [
            'text' => ['label' => 'Texte', 'description' => 'Expliquer par écrit, idéal pour un détail précis'],
            'video' => ['label' => 'Vidéo', 'description' => 'Filmer l’écran et commenter à l’oral un bug'],
            'audio' => ['label' => 'Audio', 'description' => 'Expliquer à l’oral sans partager l’écran'],
            'file' => ['label' => 'Fichier', 'description' => 'Joindre une image, un PDF ou une vidéo'],
        ],
        'thread' => [
            'open_full' => 'Ouvrir le ticket complet',
            'reply' => 'Répondre',
        ],
        'js' => [
            'ready' => 'Prêt.',
            'recording' => 'Enregistrement en cours…',
            'stopping' => 'Arrêt…',
            'uploading' => 'Téléversement…',
            'done' => 'Enregistrement prêt.',
            'screen_denied' => 'Partage d’écran annulé ou refusé.',
            'mic_denied' => 'Micro annulé ou refusé.',
            'recorder_error' => 'Erreur d’enregistrement navigateur.',
            'empty' => 'Enregistrement vide. Gardez l’onglet actif pendant la capture, puis réessayez.',
            'too_large' => 'Fichier trop volumineux. Raccourcissez l’enregistrement.',
            'timeout' => 'Téléversement trop long. Réessayez avec « Recommencer ».',
            'failed' => 'Échec du téléversement (:size Mo). Réessayez ou vérifiez la limite PHP upload_max_filesize.',
        ],
    ],

];
