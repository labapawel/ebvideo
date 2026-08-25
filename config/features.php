<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Przełączniki funkcji serwisu
    |--------------------------------------------------------------------------
    |
    | Instancja myTube bywa uruchamiana jako zamknięty serwis firmowy, gdzie
    | konta zakłada wyłącznie administrator, a filmy mają być tylko oglądane.
    | Poniższe flagi wyłączają całe funkcje – zarówno interfejs, jak i akcje
    | po stronie serwera (trasy oraz VideoPolicy), żeby nie dało się ich
    | wywołać bezpośrednim żądaniem przy ukrytych przyciskach.
    |
    */

    // Samodzielna rejestracja kont (trasy /register i odnośniki w interfejsie).
    'registration' => (bool) env('FEATURE_REGISTRATION', true),

    // Komentarze pod filmami: dodawanie, odpowiadanie i edycja.
    'comments' => (bool) env('FEATURE_COMMENTS', true),

    // Oceny filmów łapką w górę/w dół.
    'votes' => (bool) env('FEATURE_VOTES', true),

];
