<?php
/* ------------------------------------------------------------------
   WEBSITE WRITE-UP AND LISTS. Edit the text to match your organisation.
------------------------------------------------------------------- */

$ABOUT_HEADING = 'About ' . ORG_NAME;
$ABOUT_TEXT = [
    ORG_NAME . ' is a community of women learning to program in ' . ORG_LOCATION . '. '
    . 'We run free beginner workshops, training sessions and meet-ups where members build their first websites with Python and Django.',
    'Our mission is to make technology a place where every woman in Sierra Leone feels welcome, '
    . 'with mentors to guide her and a community that celebrates her progress.',
];

$SERVICES_HEADING = 'What we do';
$SERVICES = [
    ['icon' => 'calendar', 'title' => 'Workshops and training', 'text' => 'Hands-on sessions that take you from your first line of code to a working web app.'],
    ['icon' => 'book',     'title' => 'Learning library',       'text' => 'Hand-picked tutorials and guides you can follow at your own pace, with progress tracking.'],
    ['icon' => 'users',    'title' => 'Mentors and community',  'text' => 'Ask questions, share your work and get paired with an experienced developer.'],
];

$CONTACT = [
    ['icon' => 'pin',   'text' => ORG_LOCATION],
    ['icon' => 'mail',  'text' => ORG_EMAIL],
    ['icon' => 'clock', 'text' => 'Monday to Friday, 8:00 AM to 5:00 PM'],
];

// Topics are shared by member interests, events and resources.
$INTERESTS = ['Web Development', 'Python', 'Django', 'HTML & CSS', 'JavaScript', 'Design', 'Data Science', 'Career Growth'];
$LEVELS    = ['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'];
$EVENT_TYPES = ['workshop' => 'Workshop', 'training' => 'Training', 'event' => 'Event'];
$RESOURCE_TYPES = ['tutorial' => 'Tutorial', 'article' => 'Article', 'video' => 'Video', 'guide' => 'Guide', 'tool' => 'Tool'];
$FORUM_CATS = ['General', 'Help and questions', 'Show your work', 'Career and jobs', 'Events'];
