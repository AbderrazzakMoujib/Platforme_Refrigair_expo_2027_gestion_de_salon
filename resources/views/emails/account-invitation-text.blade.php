@php
    $roleLabel = match ($role) {
        'commercial' => 'Commercial',
        'responsable_conferences' => 'Responsable Conférences',
        'responsable_technique' => 'Responsable Technique',
        'finance' => 'Finance',
        default => 'Exposant',
    };
    $buttonLabel = match ($role) {
        'commercial' => 'Activer mon compte Commercial',
        'responsable_conferences' => 'Activer mon espace',
        'responsable_technique' => 'Activer mon espace Responsable Technique',
        'finance' => 'Activer mon espace Finance',
        default => 'Activer mon espace exposant',
    };
@endphp
REFRIGAIR EXPO 2027 | Activation de votre espace {{ $roleLabel }}

Bonjour {{ $user->name }},

Votre accès à la plateforme REFRIGAIR EXPO 2027 a été créé.
Adresse email de connexion : {{ $user->email }}

@if ($role === 'exposant')
Votre espace vous permet de consulter les informations de votre entreprise et de votre stand, gérer les badges, soumettre des demandes d'équipements, suivre vos demandes et notifications, demander un créneau Conférences & Lounge et contacter votre Commercial référent. Le salon se déroule du 2 au 4 février 2027 à l'OFEC de Casablanca.
@elseif ($role === 'commercial')
Votre espace vous permet de gérer vos entreprises exposantes et leurs accès, suivre les badges, gérer le catalogue partagé et les demandes d'équipements, traiter l'assistance et suivre les réservations Conférences & Lounge selon vos permissions.
@elseif ($role === 'responsable_technique')
Votre espace en lecture seule permet de consulter les équipements, l’activité des Commerciaux et Exposants, le planning Conférences & Lounge, les demandes et les réservations.
@elseif ($role === 'finance')
Votre espace Finance vous permet de suivre les demandes de devis des exposants, d’examiner leur dossier et de gérer l’envoi des documents associés.
@else
Votre espace vous permet de consulter le planning, traiter les demandes de réservation, suivre les créneaux confirmés, consulter les supports, demander une révision et échanger avec les exposants.
@endif

{{ $buttonLabel }} : {{ $activationUrl }}

@if (in_array($role, ['exposant', 'finance'], true))
Ce lien reste valide jusqu'à l'activation du compte ou sa révocation et ne peut être utilisé qu'une seule fois. Définissez votre mot de passe sur cette page. Aucun mot de passe n'est envoyé par email.
@else
Ce lien personnel expire dans 48 heures et ne peut être utilisé qu'une seule fois. Définissez votre mot de passe sur cette page. Aucun mot de passe n'est envoyé par email.
@endif

Cordialement,
L'équipe REFRIGAIR EXPO 2027
https://refrigairexpo.com

Si vous n'attendiez pas cette invitation, ignorez cet email.
