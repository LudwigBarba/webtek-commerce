<?php
function containsProfanity($text) {
    // Convert text to lowercase for case-insensitive matching
    $text = mb_strtolower($text);
    
    // List of English profanity words
    $englishProfanity = array(
        'fuck', 'shit', 'bitch', 'ass', 'dick', 'pussy', 
        'bastard', 'cunt', 'damn', 'whore', 'nigga', 'nigger',
        'slave', 'bitchass', 'dickhead', 'faggot', 'mfs', 'mf', 'motherfucker',
        'asshole', 'son of a bitch', 'son of a whore', 'son of a nigga', 'son of a nigger', 'deym', 'rape', 'rapist', 'pedophile', 'fuckin', 'shit',
        'shitty', 'cocksucker', 'cock', 'cocks', 'cocksuck', 'cocksucker', 'cocksuckers', 'cocksucking', 'cocksuckings', 'cocksucked', 'cocksucked', 'prick', 'pricks', 
        'slut', 'slutty', 'slutty ass', 'slutty bitch', 'slutty whore', 'slutty nigga', 'slutty nigger', 'slutty slave', 'slutty bitchass', 'slutty dickhead', 'slutty faggot', 'slutty mfs', 'slutty mf', 'slutty motherfucker','holyshit', 'holy shit', 'holy shit ass', 'holy shit bitch', 'holy shit whore', 'holy shit nigga', 'holy shit nigger', 'holy shit slave', 'holy shit bitchass', 'holy shit dickhead', 'holy shit faggot', 'holy shit mfs', 'holy shit mf', 'holy shit motherfucker', 'crap', 'holyshit', 'holyshet', 'dick rider', 'dickrider'

        // Add more English profanity words as needed
    );
    
    // List of Tagalog profanity words
    $tagalogProfanity = array(
        'putangina', 'tangina', 'gago', 'bobo', 'tanga', 'ulol', 
        'tarantado', 'inutil', 'putang', 'puta', 'pakyu', 'pak u',
        'lintik', 'kupal', 'kingina', 'hinayupak', 'hayup', 'hayop',
        'engot', 'buwisit', 'burat', 'bokya', 'bobita', 'bobito',
        'puking ina', 'pukingina', 'tanginaka', 'tite', 'olol', 'tanga amp', 
        'burat', 'pepe', 'puke', 'pokpok', 'bagra', 'tangina ka', 'tang ina ka', 'tang ina', 'tang ina mo', 'tanginamo','tangina mo', 'papatayin', 'papatayin mo',
        'kupal', 'kupal ka', 'papatayin kita', 'tanginamoka', 'kinginamoka', 'kinginamo ka', 'king inamo ka', 'king ina mo ka', 'kumikinang kinang ina ka', 'pota',
        'Potanginamoka', 'tang inamo'// Add more Tagalog profanity words as needed
    );
    
    // Combine both arrays
    $profanityList = array_merge($englishProfanity, $tagalogProfanity);
    
    // Check each word
    foreach ($profanityList as $word) {
        // Use word boundaries to match whole words only
        if (preg_match('/\b' . preg_quote($word, '/') . '\b/u', $text)) {
            return true;
        }
    }
    
    return false;
}
?>
