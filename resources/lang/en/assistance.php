<?php

return [

    'navigation' => [
        'group' => 'Support',
    ],

    'status' => [
        'open' => 'Open',
        'pending' => 'Pending',
        'awaiting_customer' => 'Awaiting customer',
        'closed' => 'Closed',
    ],

    'tags' => [
        'evolution' => 'Feature request',
        'improvement' => 'Improvement',
        'bug' => 'Bug',
        'discussion' => 'Discussion',
        'review' => 'Review',
    ],

    'resources' => [
        'tickets' => [
            'navigation' => 'Tickets',
            'label' => 'ticket',
            'plural' => 'tickets',
            'context' => 'Technical context',
        ],
        'faq_categories' => [
            'navigation' => 'Internal FAQ — categories',
            'label' => 'internal FAQ category',
            'plural' => 'internal FAQ categories',
        ],
        'faq_items' => [
            'navigation' => 'Internal FAQ',
            'label' => 'internal FAQ entry',
            'plural' => 'internal FAQ',
        ],
        'release_notes' => [
            'navigation' => 'What’s new',
            'label' => 'release note',
            'plural' => 'release notes',
        ],
    ],

    'fields' => [
        'title' => 'Title',
        'description' => 'Description',
        'attachment' => 'Attachment',
        'message' => 'Message',
        'status' => 'Status',
        'creator' => 'Created by',
        'assignee' => 'Assignee',
        'page_url' => 'URL',
        'user_agent' => 'Browser',
        'app_version' => 'App version',
        'created_at' => 'Created at',
        'updated_at' => 'Last activity',
        'category' => 'Category',
        'question' => 'Question',
        'answer' => 'Answer',
        'media' => 'Images / videos',
        'sort' => 'Order',
        'is_published' => 'Published',
        'published_at' => 'Publication date',
        'name' => 'Name',
        'slug' => 'Slug',
        'parent' => 'Parent category',
        'questions' => 'Questions',
        'content' => 'Content',
        'tags' => 'Tags',
    ],

    'actions' => [
        'send' => 'Send',
        'close' => 'Close',
        'change_status' => 'Change status',
        'bulk_change_status' => 'Change status',
        'assign' => 'Assign',
        'create_faq' => 'Create FAQ entry',
        'edit_tags' => 'Tags',
        'bulk_add_tags' => 'Add tags',
        'quote' => 'Quote and reply',
        'edit_message' => 'Edit',
        'delete_message' => 'Delete',
        'cancel_quote' => 'Cancel quote',
    ],

    'notifications' => [
        'status_updated' => 'Status updated',
        'statuses_updated' => '{0} No status changed|{1} Status updated for :count ticket|[2,*] Status updated for :count tickets',
        'assigned' => 'Assignee saved',
        'faq_created' => 'FAQ entry created',
        'empty_message' => 'Empty message',
        'message_sent' => 'Message sent',
        'tags_updated' => 'Tags updated',
        'message_updated' => 'Message updated',
        'message_deleted' => 'Message deleted',
    ],

    'thread' => [
        'conversation' => 'Conversation',
        'empty' => 'No messages yet.',
        'reply' => 'Reply',
        'internal_badge' => 'Internal note',
        'internal_toggle' => 'Internal note (agents only, not emailed)',
        'open_full' => 'Open full ticket',
        'edited' => 'edited',
        'replying_to' => 'Replying to :name',
        'delete_confirm' => 'Permanently delete this message and its attachments?',
    ],

    'attachment' => [
        'download' => 'Download :name',
        'no_video' => 'Your browser cannot play this video.',
    ],

    'errors' => [
        'file_too_large' => 'The file exceeds the :max MB limit.',
        'file_type' => 'This file type is not accepted.',
        'upload_reference' => 'Upload failed (invalid reference).',
    ],

    'unread' => [
        'title' => 'Support — new replies',
        'open' => 'Open ticket',
        'count' => '{1} :count support reply|[2,*] :count support replies',
        'indicator' => 'New unread reply',
        'tabs' => [
            'all' => 'All',
            'unread' => 'Unread',
        ],
    ],

    'purged' => '{0} No attachment purged.|{1} :count attachment purged.|[2,*] :count attachments purged.',

    'mail' => [
        'open' => 'Open ticket',
        'page' => 'Page: :url',
        'created' => [
            'subject' => 'New support ticket — :title',
            'title' => 'New support ticket',
            'body' => 'A new ticket was opened: **:title** by :creator.',
        ],
        'message' => [
            'subject' => 'New message — :title',
            'title' => 'New message',
            'body' => 'New message on ticket **:title**:',
        ],
        'status' => [
            'subject' => 'Status updated — :title',
            'title' => 'Ticket status updated',
            'body' => 'Ticket **:title** moved from “:from” to “:to”.',
        ],
    ],

    'hub' => [
        'kicker' => ':brand help',
        'headline' => 'How can we help?',
        'fab_open' => ':brand help',
        'fab_expand' => 'Expand :brand help',
        'fab_collapse' => 'Collapse :brand help',
        'minimize' => 'Minimize',
        'close' => 'Close',
        'back' => '← Back',
        'stop' => 'Stop',
        'stop_recording' => 'Stop recording',
        'uploading' => 'Uploading…',
        'draft_badge' => 'Ticket draft in progress',
        'recording_badge' => 'Recording in progress',
        'home' => [
            'faq' => 'FAQ',
            'faq_subtitle' => 'Frequently asked questions',
            'help_center' => 'Help center & docs',
            'help_center_subtitle' => 'Open the documentation',
            'news' => 'What’s new',
            'news_subtitle' => 'Latest updates',
            'contact' => 'Contact support',
            'contact_subtitle' => 'Create or follow a ticket',
        ],
        'faq' => [
            'search' => 'Search the FAQ…',
            'results' => 'Results',
            'no_results' => 'No matching question.',
            'categories' => 'Categories',
            'categories_back' => '← Categories',
            'empty_category' => 'Nothing in this category yet.',
            'empty' => 'The FAQ is empty for now.',
        ],
        'news' => [
            'empty' => 'No release notes published yet.',
        ],
        'tickets' => [
            'new' => 'New ticket',
            'empty' => 'No tickets yet.',
        ],
        'create' => [
            'title' => 'Title',
            'mode' => 'Mode',
            'description' => 'Description',
            'optional' => 'optional',
            'file' => 'File (max :max MB)',
            'recording' => 'Recording (max :duration)',
            'start' => 'Start',
            'start_hidden' => 'Start and hide the panel',
            'restart' => 'Start over',
            'submit' => 'Send ticket',
        ],
        'modes' => [
            'text' => ['label' => 'Text', 'description' => 'Explain in writing, best for a precise detail'],
            'video' => ['label' => 'Video', 'description' => 'Record your screen and narrate the bug'],
            'audio' => ['label' => 'Audio', 'description' => 'Explain out loud without sharing your screen'],
            'file' => ['label' => 'File', 'description' => 'Attach an image, a PDF or a video'],
        ],
        'thread' => [
            'open_full' => 'Open full ticket',
            'reply' => 'Reply',
        ],
        'js' => [
            'ready' => 'Ready.',
            'recording' => 'Recording…',
            'stopping' => 'Stopping…',
            'uploading' => 'Uploading…',
            'done' => 'Recording ready.',
            'screen_denied' => 'Screen sharing cancelled or denied.',
            'mic_denied' => 'Microphone cancelled or denied.',
            'recorder_error' => 'Browser recording error.',
            'empty' => 'Empty recording. Keep the tab active while capturing, then try again.',
            'too_large' => 'File too large. Make the recording shorter.',
            'timeout' => 'Upload took too long. Try again with “Start over”.',
            'failed' => 'Upload failed (:size MB). Try again or check PHP upload_max_filesize.',
        ],
    ],

];
