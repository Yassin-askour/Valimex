<?php
require __DIR__ . '/../../Config/config.php';
require __DIR__ . '/../verify.php';

// The former invitation targeted the retired verification workflow.
message('Les invitations de sous-livreurs sont indisponibles. Contactez VALIMEX pour gérer l’accès à votre équipe.',
    Livreur_URL_ . 'Equipe_Membres', 'error');

