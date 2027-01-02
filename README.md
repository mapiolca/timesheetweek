# TIMESHEETWEEK FOR [DOLIBARR ERP & CRM](https://www.dolibarr.org)

## 🇫🇷 Présentation

TimesheetWeek ajoute une gestion hebdomadaire des feuilles de temps fidèle à l'expérience Dolibarr. Le module renforce les cycles de validation, propose des compteurs opérationnels (zones, paniers, heures supplémentaires) et respecte les standards graphiques pour les écrans administratifs et les modèles de documents.

**Version actuelle : 2.1.0 — Dolibarr 20+ et PHP 8.0+.**

### Formules de temps de travail (2.1.0, en préparation)

Activez GRH et réactivez TimesheetWeek dans chaque entité après mise à jour. Attribuez les droits de lecture des utilisateurs et des formules, puis le droit de gestion aux responsables. La modification depuis la fiche salarié requiert aussi le droit de modifier les utilisateurs. La suppression des formules inutilisées a son propre droit.

La fiche de la formule sépare les horaires et l’onglet **Salariés**. Son compteur indique les affectations en cours. L’historique distingue aussi les périodes terminées et à venir. Pour enregistrer les changements dans **Événements/Agenda**, rechargez le module puis activez dans la configuration native de l’Agenda les trois lignes `TIMESHEETWEEK_SCHEDULE_CREATE`, `TIMESHEETWEEK_SCHEDULE_UPDATE` et `TIMESHEETWEEK_SCHEDULE_DELETE`. UPDATE couvre aussi les affectations, transferts, fins et annulations depuis les deux fiches. Chaque nouvel événement d’affectation est consultable depuis la formule et la fiche du salarié selon les droits Agenda. L’auteur reste propriétaire de l’événement. Le salarié figure parmi les utilisateurs affectés à cet événement, sans réservation de son temps. Aucun événement antérieur n’est reconstitué.

Dans **GRH → Salariés → Formules de temps de travail**, créez une formule et renseignez les durées des quatorze demi-journées en heures et minutes. Par exemple, quatre jours à 4 h + 4 h et un vendredi à 4 h + 3 h donnent 39 h. Les durées deviennent immuables dès la première affectation. Pour changer le rythme, créez une autre formule.

- Dans **Salariés**, **Modifier** corrige les dates inclusives. Laissez la fin vide pour une durée indéterminée. **Réactiver** ouvre une nouvelle période sans combler une interruption. **Supprimer** retire définitivement la période après confirmation et nécessite le droit de suppression. Une correction historique peut modifier les calculs lors d’une régénération.
- La désactivation du compte via `USER_ENABLEDISABLE` clôture les périodes en cours la veille et annule celles qui commencent le jour même ou plus tard dans l’entité courante. Réactiver le compte ne rétablit aucune période automatiquement.
- Affectez plusieurs salariés disponibles depuis la formule ou choisissez la formule et sa date d’effet à la création du salarié. Depuis sa fiche, un changement clôture la période précédente la veille. Les affectations futures incompatibles doivent être annulées avant un transfert.
- Le régime « Contrat forfait jour » existant reste déterminant. Seule une formule de forfait jours lui convient, sans valorisation horaire. Une durée RH positive incompatible avec une formule horaire bloque son affectation. Si elle manque, vérifiez le contrat avant utilisation.
- Chaque férié actif du dictionnaire applicable au pays et à l’entité est considéré comme chômé. Il prime sur les congés et RTT approuvés. La durée prévue par la formule est incluse une seule fois dans les totaux de la fiche, des listes et des PDF. Dès qu’une tâche porte une durée positive ce jour-là, seuls les pointages sont comptés pour ce jour. Effacer le dernier pointage rétablit le férié. Vérifiez le calendrier avant mise en service. Les absences ne créent aucun temps de projet et ne changent ni les soldes RH ni la règle des heures supplémentaires.
- La feuille et les PDF utilisent les durées prévues. Le reste à justifier se calcule jour par jour pour une semaine entièrement planifiée. Une semaine intégralement couverte par des absences peut être soumise sans pointage. La relance planifiée ignore une semaine couverte ou complétée, sur la semaine ISO de son échéance. Le test manuel reste disponible.
- L’approbation fige le calendrier de la semaine. Le retour en brouillon réactive le calcul. Les feuilles historiques sans instantané utilisent les informations disponibles à la consultation. Aucune affectation historique n’est inventée.

### Nouveautés de la version 2.0.5

- Les rappels respectent leur échéance, y compris lors d’un lancement immédiat natif ; le test administrateur reste disponible.
- La prochaine exécution est synchronisée avec la tâche native chargée et les erreurs d’enregistrement sont signalées. Les dates anciennes sont avancées jusqu’à une échéance future, sans rafale de rattrapage.
- Après déploiement, vérifier et corriger les dates déjà avancées à tort dans chaque entité. Aucune réactivation ni modification des fréquences existantes requise.

### Nouveautés de la version 2.0.4

- Corrige le chargement de Dolibarr dans l'aperçu des notifications de scellement pour les installations directement sous `htdocs` et sous `custom`, avec un arrêt propre si l'environnement est absent. Ce correctif répond au rejet Dolistore signalant un chemin d'inclusion unique.
- Validation locale : `python tests/SealingBootstrapTest.py` teste les deux dispositions avec un serveur PHP et un environnement minimal simulé. L'acceptation du ZIP par Dolistore reste à vérifier après sa reconstruction.

### Nouveautés de la version 2.0.3

- **Modèles de notification** : les corps de mail fournis pour les six étapes du workflow et le message générique ne contiennent plus de signature personnelle. L'auteur reste nommé dans le texte métier et le pied société est conservé lorsqu'il est prévu ; le scellement automatique garde son comportement existant.
- **Mise à niveau** : après déploiement, désactivez puis réactivez le module dans chaque entité utilisée. Une migration idempotente retire uniquement `__SENDEREMAIL_SIGNATURE__` et `__USER_SIGNATURE__` du corps des modèles de notification de l'entité courante et des modèles partagés. Les autres textes, le HTML et les destinataires sont conservés ; les miroirs techniques reprennent les corps mis à jour. Les rappels hebdomadaires ne sont pas concernés.

### Fonctionnalités principales

- Statut « Scellée » pour verrouiller les feuilles approuvées et empêcher toute modification ultérieure, avec les permissions associées.
- Redirection automatique vers la feuille existante en cas de tentative de doublon afin d'éviter les saisies multiples.
- Suivi des compteurs hebdomadaires de zones et de paniers directement sur les feuilles et recalcul automatique à chaque enregistrement.
- Saisie dédiée pour les salariés en forfait jour grâce à des sélecteurs Journée/Matin/Après-midi convertissant automatiquement les heures.
- Rappel hebdomadaire automatique par email configurable (activation, jour, heure, modèle) avec tâche planifiée dédiée et bouton d'envoi de test administrateur.
- Scellement automatique des feuilles approuvées après un délai configurable via une tâche planifiée Dolibarr native.
- Stocke l'utilisateur et la date de scellement dans des colonnes dédiées pour faciliter le suivi.
- Affichage des compteurs dans la liste hebdomadaire et ajout du libellé « Zone » sur chaque sélecteur quotidien pour clarifier la saisie.
- Capture les heures au contrat au moment de la soumission pour figer le calcul des heures supplémentaires et les PDF, même si le contrat salarié évolue ensuite.
- Ligne de total en bas de la liste hebdomadaire pour additionner heures, zones, paniers et afficher la colonne de date de validation.
- Création rapide d'une feuille d'heures via le raccourci « Ajouter » du menu supérieur.
- Affichage des dernières feuilles d'heures sous les tableaux natifs de la fiche bancaire utilisateur via `formObjectOptions`, limité par le réglage Dolibarr des listes courtes, avec lien vers la liste préfiltrée sur l'utilisateur et badge du total.
- Compatibilité Multicompany pour partager les feuilles et leur numérotation, avec options de partage dédiées et filtres multi-sélection harmonisés à l'interface native.
- Fiche mobile dédiée, sélectionnée par la détection native Dolibarr, avec saisie sans zoom iOS, navigation par jour maintenue sous le menu supérieur, autosauvegarde serveur et tampon local restaurable.
- Affichage de l'entité dans les listes et fiches en environnement Multicompany, accompagné d'un badge visuel sous la référence lorsque l'entité diffère.
- Sécurisation des requêtes SQL par entité et filtres multi-entités alignés sur les pratiques Dolibarr.
- Harmonisation du filtre de semaine avec un sélecteur ISO multi-sélection permettant de regrouper plusieurs périodes.
- Inversion des couleurs des statuts « Scellée » et « Refusée » pour respecter les codes couleur Dolibarr.
- Refonte complète de la page de configuration inspirée du module DiffusionPlans pour gérer les masques de numérotation et les modèles PDF selon les codes graphiques Dolibarr.
- Sélection du masque de numérotation via des commutateurs natifs directement depuis la configuration Dolibarr.
- Génération du PDF de la feuille directement depuis la fiche hebdomadaire avec le widget Documents et respect du modèle configuré dans l'administration.
- Événements Agenda et Notifications exposés dans les écrans natifs Dolibarr, avec substitutions disponibles pour les modèles d'e-mails.
- Création des événements Agenda portée par le mécanisme natif Dolibarr, avec nettoyage conservateur des doublons historiques en conservant l'événement qui contient la référence de la feuille.
- Onglet Événements/Agenda aligné sur le tableau natif Dolibarr, avec colonnes Réf., Date, Propriétaire, Type, Titre, Contact concerné, Objet lié et État.
- Notifications métier par étape (soumission, approbation, refus, retour en brouillon, scellement, descellement) déclarées comme événements natifs à la manière du module Diffusion, avec pictogramme TimesheetWeek et contenu personnalisable.
- Chemins documentaires centralisés par entité propriétaire et onglet Compatibilité détaillant les dépendances Dolibarr/PHP ainsi que les diagnostics Agenda.
- Onglet « À propos » dédié pour retrouver la version, l'éditeur et les ressources utiles du module.
- README bilingue (FR/EN) pour faciliter le déploiement et l'adoption.

### Installation

1. **Pré-requis** : disposer de Dolibarr 20 ou supérieur avec PHP 8.0 ou supérieur.
2. **Déploiement via l'interface** : depuis `Accueil > Configuration > Modules > Déployer un module externe`, importez l'archive `module_timesheetweek-x.y.z.zip` téléchargée sur [Dolistore](https://www.dolistore.com) ou obtenue via votre circuit de diffusion.
3. **Déploiement manuel** : copiez le répertoire du module dans `htdocs/custom/timesheetweek`, puis purgez le cache des modules depuis l'administration Dolibarr.
4. **Activation** : connectez-vous en tant que super administrateur et activez le module dans `Configuration > Modules > Projets/Temps`. L'activation exécute les scripts SQL idempotents du module.

### Mise à niveau depuis la version 1.8.3

1. Sauvegardez la base de données et le répertoire documentaire Dolibarr.
2. Déployez les fichiers de TimesheetWeek 2.1.0 à la place de l'ancienne version.
3. Désactivez puis réactivez le module afin d'exécuter les migrations idempotentes, sans supprimer les réglages existants.
4. Consultez l'onglet **Compatibilité** et vérifiez les diagnostics proposés.
5. Contrôlez dans les pages natives **Agenda** et **Notifications** que les événements, destinataires et modèles attendus sont toujours configurés.

### Configuration

- Rendez-vous dans `Configuration > Modules > TimesheetWeek` pour activer le masque de numérotation via les commutateurs natifs et sélectionner les modèles PDF souhaités.
- Configurez le scellement automatique (activation, délai, utilisateur responsable et URL publique de la racine Dolibarr) depuis la section dédiée. L'URL recommandée doit ressembler à `https://erp.example.com` ou `https://erp.example.com/dolibarr`, sans suffixe `/custom` ; elle est enregistrée séparément pour chaque entité. Si aucune URL complète ne peut être résolue, le cron scelle quand même la feuille et le courriel renvoie l'utilisateur vers son compte Dolibarr.
- Ajustez les options Multicompany via les onglets de configuration dédiés si vous partagez les feuilles de temps entre plusieurs entités.
- Utilisez les pages natives Agenda et Notifications de Dolibarr pour activer les événements automatiques et les notifications liés aux feuilles hebdomadaires.
- La configuration TimesheetWeek affiche uniquement un lien vers le module natif Notifications ; les destinataires et le modèle de courriel utilisé par les événements se règlent dans cette administration native.
- Dans la page native Notifications, configurez les événements métier `TIMESHEETWEEK_CREATE`, `TIMESHEETWEEK_SUBMIT`, `TIMESHEETWEEK_APPROVE`, `TIMESHEETWEEK_REFUSE`, `TIMESHEETWEEK_SETDRAFT`, `TIMESHEETWEEK_SEAL`, `TIMESHEETWEEK_UNSEAL` et `TIMESHEETWEEK_DELETE` avec le modèle unique `Notification TimesheetWeek`; les choix existants sont conservés à l'activation.
- À l'envoi, le module synchronise automatiquement un miroir technique `timesheetweek_send` pour que le module Notifications natif applique bien le modèle sélectionné au lieu du message standard.
- La substitution `__TIMESHEETWEEK_ACCESS__` fournit le bloc d'accès complet : lien absolu cliquable lorsqu'il est valide, sinon consigne de consultation du compte Dolibarr. La substitution historique `__TIMESHEETWEEK_URL_RAW__` reste disponible et vaut une chaîne vide lorsqu'aucun lien sûr n'existe.
- Consultez l'onglet « Compatibilité » pour vérifier les fonctionnalités disponibles selon la version Dolibarr/PHP courante.
- L'onglet « À propos » récapitule la version du module, l'éditeur et les liens de support.

### Traductions

Les fichiers de traduction sont disponibles dans `langs/en_US`, `langs/fr_FR`, `langs/de_DE`, `langs/es_ES` et `langs/it_IT`. Toute nouvelle chaîne doit être renseignée simultanément dans ces langues conformément aux pratiques Dolibarr.

## 🇬🇧 Overview

TimesheetWeek delivers weekly timesheet management that follows Dolibarr design guidelines. It enhances approval workflows, exposes operational counters (zones, meal allowances, overtime) and keeps the administration area consistent with native modules.

**Current version: 2.1.0 — Dolibarr 20+ and PHP 8.0+.**

### Work schedules (2.1.0, unreleased)

Enable HR and reactivate TimesheetWeek for each entity. Grant user and schedule read permissions, then grant schedule management to HR staff. Editing from the employee card also requires user write access. Only unused schedules can be deleted with the dedicated permission.

Under **HR → Employees → Work schedules**, enter morning and afternoon durations for each day. Assign available employees in bulk or choose a schedule and effective date on the user form. A transfer ends the previous assignment the day before. Create another schedule to change durations after first use. Check positive weekly contract hours for consistency. The existing daily-rate flag requires a daily-rate schedule without hourly credits.

Active public holidays for the entity and country are treated as non-working and take precedence over approved leave and RTT. Sheet, list and PDF totals include scheduled holiday hours once per day. Any positive task time on that date replaces the entire credit until the last entry is cleared. Review the dictionary before rollout. Credited hours remain separate from project time, overtime and leave balances. A fully scheduled week covered by absences can be submitted without time entries. Scheduled reminders skip completed weeks, using the due date’s ISO week. Approval freezes coverage for individual and summary PDFs. Drafts and older records without a snapshot use the available calendar.

### What's new in version 2.0.5

- Reminders respect their due date, including native immediate runs; the administrator test remains available.
- The next execution is synchronized with the loaded native job and persistence failures are reported. Overdue dates advance to a future occurrence without catch-up bursts.
- After deployment, check and correct dates incorrectly advanced in each entity. No reactivation or frequency change required.

### What's new in version 2.0.4

- Fixes Dolibarr loading in the sealing notification preview for installations directly under `htdocs` and under `custom`, stopping cleanly if the environment is missing. This addresses the reported Dolistore rejection for a single inclusion path.
- Local verification: `python tests/SealingBootstrapTest.py` exercises both layouts with a PHP server and a minimal simulated environment. Dolistore acceptance of the rebuilt ZIP remains to be checked.

### What's new in version 2.0.3

- **Notification templates**: the supplied bodies for the six workflow steps and the generic message no longer contain personal signatures. The business text still names the action user and keeps the company footer when configured; automatic sealing keeps its existing behavior.
- **Upgrade**: after deployment, disable and re-enable the module in each entity in use. An idempotent migration removes only `__SENDEREMAIL_SIGNATURE__` and `__USER_SIGNATURE__` from notification template bodies in the current entity and shared templates. Other text, HTML and recipients are preserved; technical mirrors use the updated bodies. Weekly reminders are unaffected.

### Main features

- Statut « Scellée » (Sealed status) to lock approved timesheets together with the related permissions.
- Automatic redirect to the existing timesheet when a duplicate creation is attempted.
- Weekly counters for zones and meal allowances with automatic recomputation on each save.
- Dedicated input for daily rate employees with Full day/Morning/Afternoon selectors that automatically convert hours.
- Configurable automatic weekly email reminder (enablement, weekday, time, template) with a dedicated scheduled task and admin test send button.
- Automatic sealing of approved timesheets after a configurable delay through a native Dolibarr scheduled task.
- Stores seal user and seal date in dedicated columns for easier tracking.
- Counter display inside the weekly list plus a « Zone » caption on each daily selector for better input guidance.
- Snapshots contract hours at submission so overtime calculations and PDFs stay aligned even if the employee contract changes later.
- Total row at the bottom of the weekly list to sum hours, zones, meals and expose the validation date column.
- Quick creation shortcut available from the top-right « Add » menu.
- Latest timesheets displayed below the native user bank card tables through `formObjectOptions`, limited by Dolibarr's short-list setting.
- Multicompany compatibility for sharing timesheets and numbering sequences, with dedicated sharing options and native-aligned multi-select filters.
- Entity details shown on lists and cards in Multicompany environments with a badge under the reference when the entity differs.
- Entity-scoped SQL queries and Multicompany filters harmonised with Dolibarr best practices.
- ISO week selector shared between list and card views, now supporting multi-selection to combine several periods.
- Swapped colours for « Scellée » and « Refusée » statuses to match Dolibarr visual cues.
- Fully redesigned setup page inspired by the DiffusionPlans module to drive numbering masks and PDF templates with Dolibarr's graphical and functional patterns.
- Numbering mask selection driven by native toggle switches directly inside Dolibarr's configuration.
- PDF generation available directly from the weekly sheet through the Documents widget, honouring the template configured in the administration area.
- Agenda events and Notifications are exposed in native Dolibarr screens, with substitutions available for email templates.
- Agenda event creation is handled by the native Dolibarr mechanism, with conservative cleanup of historical duplicates while keeping the event that contains the timesheet reference.
- The Events/Agenda tab now uses the native Dolibarr event table with Ref., Date, Owner, Type, Title, Related contact, Linked object and Status columns.
- Business step notifications (submission, approval, refusal, revert to draft, seal, unseal) are declared as native events like in the Diffusion module, with the TimesheetWeek pictogram and customizable content.
- Agenda, Notifications and navigation history use the stable external element type `timesheetweek@timesheetweek`.
- Native scheduled job settings are preserved when the module is disabled and re-enabled.
- Document paths are centralized on the owner entity and the Compatibility tab details Dolibarr/PHP dependencies and Agenda diagnostics.
- A dedicated mobile card uses Dolibarr native small-screen detection, keeps day navigation below the top menu, prevents iOS input zoom and securely autosaves drafts with a local recovery buffer.
- Dedicated « À propos » tab exposing the module version, publisher and handy resources.
- Bilingual (FR/EN) README to streamline rollout and user onboarding.

### Installation

1. **Prerequisites**: Dolibarr 20 or later with PHP 8.0 or later.
2. **Deploy from the GUI**: go to `Home > Setup > Modules > Deploy external module` and upload the `module_timesheetweek-x.y.z.zip` archive from [Dolistore](https://www.dolistore.com) or your distribution channel.
3. **Manual deployment**: copy the module directory into `htdocs/custom/timesheetweek`, then refresh the module cache from Dolibarr's administration area.
4. **Activation**: log in as a super administrator and enable the module from `Setup > Modules > Projects/Timesheets`. Activation runs the module's idempotent SQL scripts.

### Upgrading from version 1.8.3

1. Back up the Dolibarr database and document directory.
2. Deploy the TimesheetWeek 2.1.0 files over the previous version.
3. Disable and re-enable the module to run its idempotent migrations without deleting existing settings.
4. Open the **Compatibility** tab and review the reported diagnostics.
5. Check the native **Agenda** and **Notifications** pages to confirm that the expected events, recipients and templates remain configured.

### Configuration

- Visit `Setup > Modules > TimesheetWeek` to switch on the numbering mask and enable the PDF templates you want to expose.
- Configure automatic sealing (enablement, delay, responsible user, and public Dolibarr root URL) from the dedicated section. The recommended URL must look like `https://erp.example.com` or `https://erp.example.com/dolibarr`, without a `/custom` suffix; it is stored separately for each entity. If no complete URL can be resolved, the cron still seals the timesheet and the email directs the user to their Dolibarr account.
- In Multicompany contexts, tune the sharing preferences through the dedicated configuration tabs.
- Use the native Dolibarr Agenda and Notifications pages to enable automatic events and notifications related to weekly timesheets.
- TimesheetWeek setup only displays a link to the native Notifications module; recipients and the email template used by events are configured in that native administration page.
- In the native Notifications page, configure business events `TIMESHEETWEEK_CREATE`, `TIMESHEETWEEK_SUBMIT`, `TIMESHEETWEEK_APPROVE`, `TIMESHEETWEEK_REFUSE`, `TIMESHEETWEEK_SETDRAFT`, `TIMESHEETWEEK_SEAL`, `TIMESHEETWEEK_UNSEAL` and `TIMESHEETWEEK_DELETE` with the single `Notification TimesheetWeek` template; existing selections are preserved on activation.
- When sending, the module automatically synchronizes a technical `timesheetweek_send` mirror so the native Notifications module applies the selected template instead of the standard message.
- The `__TIMESHEETWEEK_ACCESS__` substitution provides the complete access block: a clickable absolute link when valid, otherwise the Dolibarr-account instruction. The historical `__TIMESHEETWEEK_URL_RAW__` substitution remains available and is empty when no safe link exists.
- Open the Compatibility tab to check feature availability for the current Dolibarr/PHP version.
- The « À propos » tab summarises the module version, publisher and support links.

### Translations

Translation sources are stored under `langs/en_US`, `langs/fr_FR`, `langs/de_DE`, `langs/es_ES` and `langs/it_IT`. Please keep these locales aligned for every new string to stay compatible with Dolibarr's translation workflow.

Other external modules are available on [Dolistore.com](https://www.dolistore.com).

## Vérification du correctif 2.0.2 / Fix verification

Le lien du scellement utilise, dans cet ordre, le réglage de l'entité propriétaire,
l'URL Multicompany, la racine native `$dolibarr_main_url_root` et le chemin absolu
retourné par `dol_buildpath()`. Aucun domaine client n'est codé en dur.
Après déploiement, vérifier l'URL publique dans les réglages du module de l'entité
concernée, puis lancer un scellement de test avec SMTP de capture. Un ancien mail
ne change pas après mise à jour. Si un nouveau mail contient encore `https:/custom`,
vérifier les fichiers réellement déployés, le cache PHP et tout lien saisi en dur
dans le modèle personnalisé ; ne pas réinitialiser les modèles de l'administrateur.

Mobile : références de tâches masquées jusqu'à 480 px (sauf tâche sans libellé),
références de projets conservées, colonne de temps réservée à `5.5rem` et clavier
texte permettant de saisir `:`. Les noms des champs et l'autosauvegarde sont inchangés.

Validation locale du complément : six tests PHP sous PHP 8.4, lint des fichiers PHP,
et `node tests/MobileLayoutTest.cjs` avec Playwright et Edge installé (largeurs
320/360/393/480/600/768 px, HTML et styles natifs simulés). Le test de lien simule
le retour CLI `https:/custom/...` et vérifie le domaine complet ou le repli sans lien.
Ce ne sont pas des essais sur une instance Dolibarr : cron réel, capture SMTP,
Multicompany réel et matrice Dolibarr 20–25 restent à exécuter. PHPStan n'est pas
disponible dans l'environnement de validation.

English: the native instance root now qualifies relative CLI paths after owner
and Multicompany settings. No customer domain is hardcoded. Deploy the complete
patch and verify a newly generated email using a test instance and SMTP capture;
existing emails are unchanged. Mobile task references hide up to 480 px while
time entry keeps a reserved width and a keyboard allowing a colon. Browser tests
use simulated markup; real Dolibarr/SMTP and versions 20–25 are not validated.

## Licenses

### Main code

GPLv3 or (at your option) any later version. See file COPYING for more information.

### Documentation

All texts and README files are licensed under [GFDL](https://www.gnu.org/licenses/fdl-1.3.en.html).
