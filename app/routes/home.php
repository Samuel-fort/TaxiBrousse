<?php
Flight::route('GET /', function () {
    render('home', array(
        'title' => 'Accueil',
        'currentUser' => Auth::currentUser()
    ));
});
