# TP Symfony : API JSON `/contact`

API JSON réalisée avec Symfony 8.1 (PHP 8.5, Doctrine, MySQL) qui permet de créer, lire et modifier des contacts.

| Méthode | Route | Rôle |
|---|---|---|
| `POST` | `/contact` | Crée un contact (au plus un par email et par minute) |
| `GET` | `/contact/{id}` | Renvoie un contact |
| `PATCH` | `/contact/{id}` | Modifie un contact |

Le code se trouve dans le dossier `app/` :

- `src/Controller/ContactController.php` : les trois routes
- `src/Dto/ContactPayload.php` : le payload attendu et ses règles de validation
- `src/Entity/Contact.php` : l'entité stockée dans la table `contact`
- `src/Repository/ContactRepository.php` : la requête utilisée pour la limite d'un contact par minute
- `src/EventListener/ApiExceptionListener.php` : transforme toutes les erreurs en réponses JSON
- `tests/Controller/ContactControllerTest.php` : les tests fonctionnels

---

## 1. Installation

Il faut Docker et Docker Compose.

```bash
git clone https://github.com/AdalbertMboudou01/TP-Symfony-Mastere1-Dev.git
cd TP-Symfony-Mastere1-Dev

# Construit et démarre les conteneurs app (PHP/Apache) et mysql
docker compose up -d --build

# Installe les dépendances PHP
docker compose exec app composer install

# Crée la base et la table contact
# (si MySQL n'est pas encore prêt, attendre quelques secondes et relancer)
docker compose exec app php bin/console doctrine:database:create --if-not-exists
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction
```

## 2. Lancer le serveur

L'API passe par le serveur Symfony, sur le port 8000 :

```bash
docker compose exec app symfony serve -d --no-tls --port=8000 --allow-all-ip
```

L'API répond alors sur **http://localhost:8000**.

Pour arrêter le serveur : `docker compose exec app symfony server:stop`

> Le port 8080 (Apache) ne sert pas l'application Symfony : utiliser le port 8000.

## 3. Tester l'API à la main

Les exemples utilisent `curl` dans un terminal bash (Linux, macOS ou Git Bash sous Windows).
Sous PowerShell, il est plus simple d'utiliser Postman ou Insomnia avec les mêmes requêtes.

> Dans les réponses, `curl` affiche les accents sous forme échappée (`é` pour `é`).
> C'est du JSON valide : un client HTTP comme Postman les affiche normalement.

### Règles de validation (POST et PATCH)

Le corps de la requête doit être du JSON envoyé avec l'en-tête `Content-Type: application/json`, et contenir les trois champs :

| Champ | Règle |
|---|---|
| `email` | obligatoire, email valide, moins de 255 caractères |
| `object` | obligatoire, entre 10 et 50 caractères |
| `content` | obligatoire, entre 10 et 5000 caractères |

### Créer un contact : `POST /contact`

```bash
curl -i -X POST http://localhost:8000/contact \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","object":"Question sur le TP","content":"Bonjour, ceci est un message de test."}'
```

Réponse **201 Created** :

```json
{
  "id": 1,
  "dateOfCreation": "2026-12-09T10:49:59+00:00",
  "dateOfUpdate": "2026-12-09T10:49:59+00:00",
  "email": "john@example.com",
  "object": "Question sur le TP",
  "content": "Bonjour, ceci est un message de test."
}
```

### Limite d'un contact par minute

Renvoyer la même requête (même email) moins d'une minute après donne **429 Too Many Requests**, avec l'en-tête `Retry-After: 60` :

```json
{ "error": "Un contact a déjà été enregistré avec cet email il y a moins d'une minute. Réessayez plus tard." }
```

Avec un autre email, la création fonctionne. Si plusieurs requêtes avec le même email arrivent en même temps, un verrou (`symfony/lock`) garantit qu'une seule est enregistrée.

### Lire un contact : `GET /contact/{id}`

```bash
curl -i http://localhost:8000/contact/1
```

Réponse **200 OK** avec le contact, au même format que pour la création.

Si l'id n'existe pas : **404 Not Found**.

```bash
curl -i http://localhost:8000/contact/999
```

```json
{ "error": "Le contact 999 est introuvable." }
```

### Modifier un contact : `PATCH /contact/{id}`

Les trois champs sont obligatoires, avec les mêmes règles que pour la création.

```bash
curl -i -X PATCH http://localhost:8000/contact/1 \
  -H "Content-Type: application/json" \
  -d '{"email":"john@example.com","object":"Objet modifié du message","content":"Contenu modifié après coup."}'
```

Réponse **200 OK** avec le contact modifié. `dateOfCreation` ne change pas et `dateOfUpdate` prend la date de la modification :

```json
{
  "id": 1,
  "dateOfCreation": "2026-12-09T10:49:59+00:00",
  "dateOfUpdate": "2026-12-09T10:50:55+00:00",
  "email": "john@example.com",
  "object": "Objet modifié du message",
  "content": "Contenu modifié après coup."
}
```

Si l'id n'existe pas : **404**. Si les données sont invalides : **422** (voir ci-dessous).

### Cas d'erreur

| Cas | Exemple | Statut |
|---|---|---|
| Données invalides ou manquantes | `-d '{"email":"pas-un-email","object":"court"}'` | **422** Unprocessable Entity |
| JSON mal formé | `-d '{"email": '` | **400** Bad Request |
| `Content-Type` absent ou pas en JSON | requête sans l'en-tête `-H "Content-Type: application/json"` | **415** Unsupported Media Type |
| Mauvaise méthode HTTP | `curl -i http://localhost:8000/contact` (GET au lieu de POST) | **405** Method Not Allowed |
| Contact introuvable | `curl -i http://localhost:8000/contact/999` | **404** Not Found |
| Même email il y a moins d'une minute | voir plus haut | **429** Too Many Requests |

Pour une erreur de validation, la réponse liste les problèmes champ par champ :

```bash
curl -i -X POST http://localhost:8000/contact \
  -H "Content-Type: application/json" \
  -d '{"email":"pas-un-email","object":"court"}'
```

```json
{
  "error": "Les données envoyées sont invalides.",
  "violations": {
    "email": ["L'email n'est pas valide."],
    "object": ["L'objet doit faire au moins 10 caractères."],
    "content": ["Le contenu est obligatoire."]
  }
}
```

Toutes les autres erreurs renvoient un objet `{ "error": "..." }`.

## 4. Lancer les tests automatisés

Les tests utilisent une base séparée, `mygame_test`, à créer une seule fois :

```bash
docker compose exec app php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec app php bin/console doctrine:migrations:migrate --env=test --no-interaction
```

Puis, pour lancer les tests :

```bash
docker compose exec app php bin/phpunit
```

Résultat attendu : `OK (12 tests, 45 assertions)`.

Pendant les tests, des lignes `[error] Uncaught PHP Exception ...` s'affichent. C'est normal : Symfony y enregistre les erreurs que les tests provoquent volontairement (422, 400, 405).

Les tests couvrent la création, la limite d'un contact par minute, la validation (champs invalides, manquants ou `null`, email trop long), le JSON mal formé, la mauvaise méthode HTTP, la lecture, le contact introuvable et la modification.
