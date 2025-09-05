# Script de publication sur GitHub pour Airport Captive Portal
# Exécutez ces commandes dans l'ordre dans votre terminal PowerShell

# 1. Initialiser le dépôt Git
git init

# 2. Ajouter tous les fichiers au staging
git add .

# 3. Faire le premier commit
git commit -m "Initial commit: Airport Captive Portal v1.0.0

- Interface moderne avec Bootstrap 4
- Détection automatique des appareils (iOS, Android, Windows)
- Support complet des tests de connectivité
- Système de logging avancé
- Gestion ACL intégrée
- Configuration JSON flexible pour EvilPortal"

# 4. Renommer la branche principale en 'main' (standard GitHub)
git branch -M main

# 5. Ajouter le remote GitHub (remplacez 'votre-username' par votre nom d'utilisateur GitHub)
git remote add origin https://github.com/votre-username/airport-captive-portal.git

# 6. Pousser le code vers GitHub
git push -u origin main

# Commandes supplémentaires utiles :

# Pour ajouter des modifications futures :
# git add .
# git commit -m "Description des modifications"
# git push

# Pour créer une nouvelle branche :
# git checkout -b feature/nouvelle-fonctionnalite

# Pour revenir à la branche principale :
# git checkout main

# Pour voir le statut :
# git status

# Pour voir l'historique des commits :
# git log --oneline
