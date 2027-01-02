# CHANGELOG MODULE TIMESHEETWEEK FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

## 2.1.0 (non publiée / unreleased)

- Les totaux incluent les heures prévues les jours fériés sans pointage sur tâche. / Totals include scheduled public holiday hours on dates without positive task time.

- Correction, réactivation et suppression des affectations avec suivi Agenda. Clôture automatique à la désactivation du salarié dans l’entité courante. / Edit, resume and delete assignments with Agenda tracking. Disabling an employee closes assignments in the current entity.
- La synthèse PDF indique les semaines sélectionnées par année ISO, sans inclure les semaines intermédiaires non sélectionnées. / PDF summaries list selected weeks by ISO year, preserving gaps.
- Un même événement Agenda apparaît sur la formule et la fiche du salarié pour les nouvelles affectations, fins et annulations, sans reprise rétroactive. / New assignments, endings and cancellations share one Agenda event across both cards. No backfill.
- Fiche native, onglet Salariés et historique des affectations. Après rechargement, activer les trois événements TIMESHEETWEEK_SCHEDULE_* dans l’Agenda natif. / Native schedule card and employee history. Enable the three schedule events in Agenda after reloading the module.
- Formules hebdomadaires par demi-journée, affectations datées depuis la formule et la fiche salarié, contrôle du contrat et du forfait jours. / Weekly schedules with dated assignments from either form, contract and daily-rate checks.
- Priorité des fériés sur les congés et RTT, valorisation distincte des heures travaillées, soumission sans ligne pour les semaines entièrement couvertes et adaptation des relances. / Public holiday priority, separate absence credits, fully covered weeks without time entries and updated reminders.
- L’approbation conserve un instantané des absences pour les PDF individuels et récapitulatifs. Les anciennes feuilles sans instantané restent calculées à la lecture. / Approval freezes absence data for both PDFs. Older sheets without snapshots are calculated on demand.
- Réactiver le module par entité pour créer les trois tables, enregistrer le menu, les droits et le hook utilisateur. Attribuer les droits et vérifier le calendrier avant les affectations. / Reactivate per entity to install three tables, menu, permissions and user hook. Grant permissions and verify holidays before assigning employees.

## 2.0.5 (2026-11-16)

- Empêche les rappels avant leur échéance et les renvois toutes les cinq minutes ; les lancements immédiats natifs respectent la date, le test administrateur reste disponible. / Prevents reminders before their due date and repeated sends every five minutes; native immediate runs respect the date while the administrator test remains available.
- Synchronise la prochaine exécution avec l’objet cron natif chargé et signale les échecs d’enregistrement ; avance les dates anciennes jusqu’à une échéance future sans rafale de rattrapage. / Synchronizes the next execution with the loaded native cron object, reports persistence failures and advances overdue dates without catch-up bursts.
- Après déploiement, vérifier et corriger dans chaque entité les dates déjà avancées à tort par l’ancienne version ; aucune réactivation requise. / After deployment, check and correct dates previously advanced incorrectly in each entity; no reactivation required.

## 2.0.4 (2026-10-28)

- Corrige le chargement de Dolibarr dans l'aperçu des notifications de scellement avec deux chemins d'inclusion, pour les installations à la racine de `htdocs` et sous `custom`, conformément au contrôle de paquet Dolistore. / Fixes Dolibarr loading in the sealing notification preview with two inclusion paths, supporting installations directly under `htdocs` and under `custom`, as required by the Dolistore package check.
- Arrête proprement l'aperçu lorsque l'environnement Dolibarr est introuvable. / Stops the preview cleanly when the Dolibarr environment cannot be found.

## 2.0.3 (2026-10-26)

- Retire les signatures personnelles des modèles de notification fournis pour les six étapes du workflow et le message générique, en conservant le nom de l'auteur dans le texte métier et le pied société lorsqu'il est prévu. / Removes personal signatures from the supplied notification templates for the six workflow steps and the generic message, preserving the action user's name in the business text and the company footer when configured.
- À l'activation, retire de manière idempotente les deux marqueurs de signature du corps des modèles de notification existants de l'entité courante et des modèles partagés, puis synchronise leurs miroirs techniques. Réactiver le module dans chaque entité utilisée après déploiement ; les autres contenus personnalisés, destinataires et rappels hebdomadaires sont conservés. / On activation, idempotently removes both signature placeholders from existing notification bodies in the current entity and shared templates, then synchronizes their technical mirrors. Re-enable the module in each entity in use after deployment; other custom content, recipients and weekly reminders are preserved.

## 2.0.2 (27/08/2026)

- Complète les liens du cron avec la racine d'instance configurée dans Dolibarr lorsque les chemins alternatifs sont relatifs, sans remplacer les réglages de l'entité propriétaire. / Qualifies cron links with the configured Dolibarr instance root when alternative paths are relative, preserving owner-entity settings.
- Sur mobile, réserve la largeur de saisie nécessaire au format `00:00`, permet le retour à la ligne des libellés et masque les références de tâches jusqu'à 480 px, sans masquer les références de projets. / On mobile, reserves room for `00:00`, wraps labels and hides task references up to 480 px without hiding project references.
- Corrige les notifications de scellement automatique : le lien d'accès direct est résolu depuis la configuration de l'entité propriétaire, puis depuis l'URL Multicompany ou l'URL native Dolibarr uniquement lorsqu'elles sont absolues et contiennent un hôte. Si aucun lien sûr n'existe, la feuille reste scellée, la notification invite à la consulter depuis le compte Dolibarr et le cron remonte un avertissement non bloquant. / Fixes automatic sealing notifications: the direct-access link is resolved from the owner entity configuration, then from the Multicompany URL or native Dolibarr URL only when absolute and host-qualified. If no safe link exists, the timesheet remains sealed, the notification directs the user to their Dolibarr account, and the cron reports a non-blocking warning.
- Supprime des courriels de scellement automatique les substitutions de signature utilisateur, de signature d'expéditeur et de pied de modèle contenant le nom de la société, sans modifier les autres notifications. / Removes the user signature, sender signature and company-name template footer substitutions from automatic sealing emails without changing other notifications.
- Ajoute le bloc de substitution `__TIMESHEETWEEK_ACCESS__`, conserve `__TIMESHEETWEEK_URL_RAW__` vide en l'absence de lien valide, prend en charge les modèles historiques et utilise en mémoire le routeur natif livré lorsque la sélection de modèle est absente ou invalide. / Adds the `__TIMESHEETWEEK_ACCESS__` substitution block, keeps `__TIMESHEETWEEK_URL_RAW__` empty when no valid link exists, supports historical templates, and uses the bundled native router in memory when the template selection is missing or invalid.
- Fournit aux administrateurs un aperçu sans envoi du courriel résolu, basé sur la feuille d'identifiant `1` par défaut ou sur l'identifiant fourni dans l'URL. / Provides administrators with a non-sending preview of the resolved email, based on timesheet ID `1` by default or the identifier supplied in the URL.

## 2.0.1 (30/07/2026)

- Introduit une fiche mobile dédiée, sélectionnée par la détection native Dolibarr, avec navigation journalière maintenue sous le menu supérieur, contraste renforcé du jour actif et saisie adaptée à iOS sans zoom automatique. / Introduces a dedicated mobile card selected through native Dolibarr detection, with day navigation kept below the top menu, stronger active-day contrast and iOS-friendly input without automatic zoom.
- Protège les brouillons mobiles par une autosauvegarde serveur sécurisée, une file d’enregistrement séquentielle, une détection des conflits de révision et un tampon local restaurable après une déconnexion. / Protects mobile drafts through secure server autosave, a sequential save queue, revision-conflict detection and a restorable local buffer after disconnection.
- Corrige le courriel de scellement automatique pour mentionner l’utilisateur configuré pour le scellement et fournir un lien public complet vers la feuille. / Fixes the automatic sealing email so it names the configured sealing user and provides a complete public link to the timesheet.
- Aligne Agenda et Notifications sur les mécanismes natifs Dolibarr : élément externe stable, événements métier configurables, onglet Agenda natif, substitutions et modèle de courriel routeur unique personnalisable. / Aligns Agenda and Notifications with native Dolibarr mechanisms: stable external element, configurable business events, native Agenda tab, substitutions and a single customizable router email template.
- Migre de manière idempotente les anciennes déclarations Agenda et Notifications, nettoie prudemment les doublons historiques et préserve les modèles, destinataires et réglages déjà configurés. / Idempotently migrates legacy Agenda and Notification declarations, conservatively cleans historical duplicates and preserves existing templates, recipients and settings.
- Renforce la gestion documentaire avec les répertoires de l’entité propriétaire, l’accès natif aux PDF, la régénération documentaire et la conservation de `last_main_doc`. / Strengthens document management with owner-entity directories, native PDF access, document regeneration and `last_main_doc` persistence.
- Renforce la compatibilité Multicompany, les contrôles de droits, les filtres d’entité, la protection CSRF et la conservation des réglages lors des désactivations et réactivations. / Strengthens Multicompany compatibility, permission checks, entity filtering, CSRF protection and settings preservation across module disable and re-enable cycles.
- Ajoute l’affichage natif des dernières feuilles sur la fiche bancaire utilisateur, améliore les liens `getNomUrl()`, les informations d’audit et harmonise les vues mobile et ordinateur avec les codes graphiques Dolibarr. / Adds native latest-timesheet display on the user bank card, improves `getNomUrl()` links and audit information, and aligns mobile and desktop views with Dolibarr design patterns.
- Établit le socle de compatibilité à Dolibarr 20+ et PHP 8.0+, ajoute l’onglet Compatibilité avec ses diagnostics et met en conformité la numérotation des permissions et les réglages administratifs. / Establishes the compatibility baseline at Dolibarr 20+ and PHP 8.0+, adds the Compatibility tab with diagnostics, and aligns permission numbering and administration settings.

## 1.8.3 (29/06/2026)
- Exclut les feuilles des salariés au forfait jour de la demande de justification des heures supplémentaires lors de l'approbation, tout en conservant le contrôle pour les salariés horaires. / Excludes daily-rate employees' timesheets from overtime justification during approval while keeping the check for hourly employees.

## 1.8.2 (08/06/2026)
- Sécurise le rappel hebdomadaire contre les doubles envois en environnement Multicompany avec verrou MySQL, déduplication globale par email et replanification après traitement. / Secures the weekly reminder against duplicate sends in Multicompany environments with a MySQL lock, global email deduplication and rescheduling after processing.

## 1.8.1 (25/05/2026)
- Préserve les réglages de partage Multicompany lors de l'activation et de la désactivation du module. / Preserves Multicompany sharing settings when enabling or disabling the module.
- Ajoute les traductions manquantes du partage de numérotation et les libellés de jours fériés. / Adds missing numbering-sharing translations and public-holiday labels.
- Filtre les feuilles, sélecteurs, actions AJAX et PDF selon l'accès du salarié à l'entité courante. / Filters sheets, selectors, AJAX actions and PDFs according to the employee's access to the current entity.
- Ajoute le paramètre `TIMESHEETWEEK_SHOW_ALL_MULTICOMPANY_USERS_TIMESHEET` pour afficher toutes les feuilles des entités partagées lorsque le partage Multicompany est actif. / Adds the `TIMESHEETWEEK_SHOW_ALL_MULTICOMPANY_USERS_TIMESHEET` setting to show all timesheets from shared entities when Multicompany sharing is enabled.
- Traite un jour férié recouvrant un congé comme un jour férié saisissable, non compté en congé, avec affichage dédié dans l'interface et les PDF. / Treats a public holiday overlapping leave as editable public-holiday time, excluded from leave totals and displayed accordingly in the UI and PDFs.

## 1.8 (02/05/2026)
- Ajoute la saisie et la persistance du motif sur validation/refus, avec affichage contextuel sur la fiche. / Adds motif capture and persistence on approve/refuse with contextual display on the card.
- Ajoute les réglages de justification des heures supplémentaires (interrupteur + seuil HH:mm) dans la configuration module. / Adds overtime justification settings (switch + HH:mm threshold) in module setup.
- Ajoute le support des congés et RTT approuvés dans la fiche hebdomadaire avec placeholders dédiés et verrouillage conditionnel des champs. / Adds support for approved leave and RTT in the weekly card with dedicated placeholders and conditional field locking.
- Ajoute trois permissions de déverrouillage des congés (`disableownholiday`, `disablechildholiday`, `disableallholiday`). / Adds three leave unlock permissions (`disableownholiday`, `disablechildholiday`, `disableallholiday`).
- Affiche les congés/RTT (y compris demi-journées) dans le PDF standard de feuille hebdomadaire. / Displays leave/RTT (including half-days) in the standard weekly timesheet PDF.
- Ajoute des colonnes dédiées « jours de congés » et « jours RTT » dans la synthèse PDF massaction lorsque des valeurs existent. / Adds dedicated "leave days" and "RTT days" columns in the mass-action summary PDF when values exist.
- Raccourcit les libellés FR de la synthèse PDF pour optimiser la largeur des colonnes (`Heures supp.`, `Dépl. Zone X`). / Shortens FR summary PDF labels to optimize column width (`Heures supp.`, `Dépl. Zone X`).

## 1.7.2 (27/01/2026)
- Respecte MAIN_DISABLE_FORCE_SAVEAS pour les liens PDF (aperçu, téléchargement, redirections). / Honors MAIN_DISABLE_FORCE_SAVEAS for PDF links (preview, download, redirects).
- Ajuste la hauteur des lignes du tableau de synthèse PDF selon le contenu. / Adjusts summary PDF table row height based on content.
- Ajoute le scelleur et la date de scellement dans la synthèse PDF générée par la massaction. / Adds the sealer and seal date in the summary PDF generated by the mass action.
- Met à jour les métadonnées de scellement (fk_user_seal, date_seal) lors du scellement via l'action de masse. / Updates seal metadata (fk_user_seal, date_seal) during the mass action sealing.
- Met à jour les métadonnées de scellement (fk_user_seal, date_seal) lors des scellements manuels et automatiques. / Updates seal metadata (fk_user_seal, date_seal) during manual and automatic sealing.
- Met à jour les métadonnées de scellement (fk_user_seal, date_seal) lors du scellement manuel. / Updates seal metadata (fk_user_seal, date_seal) during manual sealing.
- Ajoute les colonnes fk_user_seal et date_seal sur llx_timesheet_week avec les index associés. / Adds fk_user_seal and date_seal columns on llx_timesheet_week with the related indexes.

## 1.7.1 (25/01/2026)
- Corrige un problème pouvant empecher la création des PDF chez certains utilisateurs / Fix an issue that could break the PDF's generation for some users.

## 1.7.0 (14/01/2026)
- Ajoute un scellement automatique des feuilles approuvées après un délai configurable via une tâche planifiée Dolibarr native. / Adds automatic sealing of approved timesheets after a configurable delay through a native Dolibarr scheduled task.

## 1.6.2 (02/01/2026)
- Correctif : ajout de TimesheetWeek::initAsSpecimen() pour éviter une erreur fatale lors de l’aperçu du modèle de numérotation “advanced”. / Fix: add missing TimesheetWeek::initAsSpecimen() to prevent a fatal error when previewing the “advanced” numbering model.
- Correctif : prise en charge de action=updateMask dans la page de configuration pour enregistrer correctement le masque “advanced” (TIMESHEETWEEK_ADVANCED_MASK). / Fix: handle action=updateMask in setup page to correctly save the “advanced” mask (TIMESHEETWEEK_ADVANCED_MASK).
- Envoie les notifications de changement d'état avec des versions HTML pour conserver les actions et caractères spéciaux. / Sends status change notifications with HTML variants to preserve actions and special characters.
- Décode les entités HTML dans les objets générés pour afficher correctement les accents dans les courriels. / Decodes HTML entities in generated subjects to display accented characters correctly in emails.
- Calcule la signature des notifications en utilisant MAIN_APPLICATION_TITLE ou, à défaut, le nom de la société. / Builds notification signatures using MAIN_APPLICATION_TITLE or, if unavailable, the company name.
- Ajoute les traductions de TimesheetWeek en allemand, espagnol et italien. / Adds German, Spanish and Italian translations for TimesheetWeek.
- Aligne les traductions et la documentation pour les locales en_US, fr_FR, de_DE, es_ES et it_IT. / Aligns translations and documentation for en_US, fr_FR, de_DE, es_ES and it_IT locales.
- Corrige l'ajout du modèle de template par défaut pour les installations Dolibarr utilisant multicompany. / Fixes adding the default template model for Dolibarr instances using multicompany.
- Corrige le retour d'information lors de l'exécution du rappel de feuille d'heures. / Fixes the feedback returned when running the timesheet reminder.

## 1.6.1 (08/12/2025)
- Fige les heures contractuelles dans la fiche hebdomadaire et les PDF pour conserver le contexte en cas d'évolution du contrat. / Freezes contract hours in the weekly card and PDFs to preserve context when an employee contract changes.

## 1.6.0 (05/12/2025)
- Ajoute un rappel hebdomadaire automatique par email configurable (activation, jour, heure, modèle) et une tâche planifiée dédiée avec bouton de test administrateur.
 / Adds a configurable automatic weekly email reminder (enablement, day, time, template) plus a dedicated scheduled task and admin test button.

## 1.5.0 (01/12/2025)
- Ajoute une action de masse pour générer un PDF unique fusionnant les feuilles sélectionnées en utilisant le modèle par défaut. / Adds a mass action to generate a single merged PDF for selected timesheets using the default template.

## 1.4.2 (01/12/2025)
- Corrige le masquage par défaut des tâches dont la progression est de 100% dans les feuilles.
  / Fixes the default hiding of tasks with 100% progress in sheets.

## 1.4.1 (26/11/2025)
- Met à jour automatiquement la durée effective des tâches après validation d'une feuille en se basant sur les temps consommés.
  / Automatically updates tasks' effective duration after approving a sheet based on consumed times.
- Réajuste la durée effective des tâches lors du retour d'une feuille approuvée en brouillon pour refléter les temps restants.
  / Readjusts tasks' effective duration when reverting an approved sheet to draft to reflect remaining times.
 - Ajoute la vérification de la dernière version disponible sur le Dolistore/Add a check for the latest version available on Dolistore.

## 1.4.0
- Ajoute un interrupteur d'administration pour activer le sélecteur quart de jour des salariés au forfait jour. / Adds an admin switch to enable the quarter-day selector for daily-rate employees.
- Affiche les durées forfait jour (0.25, 0.5 et 1 jour) dans les PDF standard et de synthèse lorsque le quart de jour est actif. / Displays the daily-rate durations (0.25, 0.5 and 1 day) inside the standard and summary PDFs whenever quarter-day mode is enabled.

## 1.3.0
- Active la génération de PDF depuis la fiche hebdomadaire avec le widget Documents Dolibarr et respecte les modèles configurés dans la page de setup. / Enables PDF generation from the weekly sheet using Dolibarr's Documents widget and honours the templates configured in the setup page.
- Introduit le modèle PDF « standard_timesheetweek » basé sur la synthèse partagée afin de produire les fichiers dans le répertoire documentaire Dolibarr. / Introduces the "standard_timesheetweek" PDF model powered by the shared summary engine so files land into Dolibarr's document directory.

## 1.2.0
- Ajoute le support des contrats « Cadre au forfait jour » avec sélecteurs Journée/Matin/Après-midi et conversion automatique des durées en base. / Adds support for "daily rate" contracts with Full day/Morning/Afternoon selectors and automatic duration conversion.
- Crée l'extrafield salarié « Contrat forfait jour » et stocke la sélection correspondante dans la colonne dédiée. / Creates the employee extrafield "Daily rate contract" and stores the related selection in the dedicated column.
- Complète les traductions « LastModification » et « TotalDays » pour harmoniser l'affichage du forfait jour. / Completes the "LastModification" and "TotalDays" translations to harmonise the daily rate display.
- Adapte le PDF de synthèse pour afficher les salariés au forfait jour en jours travaillés et masque les colonnes déplacements/paniers/heures supplémentaires. / Adapts the summary PDF to show daily-rate employees in worked days and hides the trips/meals/overtime columns.

## 1.1.1
- Mise à "plat" des permissions pour régler un problème d'affichage des PDF. / "Flattening" permissions to fix a PDF display issue.

## 1.1.0
- Ajoute la massaction « Générer le PDF de synthèse » afin de produire un récapitulatif multi-salariés dans un PDF conforme aux standards Dolibarr. / Adds the "Generate summary PDF" mass action to produce a multi-employee PDF recap compliant with Dolibarr standards.

## 1.0.7
- Harmonise les pictogrammes d'approbation et de refus avec les icônes Dolibarr natives. / Harmonises the approval and refusal pictograms with native Dolibarr icons.
- Ajoute la massaction « Sceller » et applique les contrôles de permissions Dolibarr aux actions de masse. / Adds the "Seal" mass action and applies Dolibarr permission checks to bulk operations.
- Limite la suppression massive aux feuilles en brouillon et avertit en cas de sélection invalide. / Restricts bulk deletion to draft sheets and warns when invalid selections are detected.
- Complète les traductions de la liste pour les actions de masse. / Completes list translations for bulk actions.


## 1.0.6
- Réorganise le menu gauche pour afficher « Nouvelle feuille » avant « Liste ». / Reorders the left menu to display "New sheet" before "List".
- Ajoute les entrées « TimesheetWeek » dans les menus principaux Agenda et Projet. / Adds the "TimesheetWeek" entries under the Agenda and Project main menus.
- Réaligne le sélecteur de limite sur le script standard Dolibarr pour conserver l'ergonomie native. / Realigns the limit selector with the standard Dolibarr script to preserve the native ergonomics.
- Affiche le nombre total de feuilles dans le titre et la barre de liste. / Displays the total number of sheets in the title and the list toolbar.
- Laisse le filtre salarié vide par défaut afin d'éviter toute sélection implicite. / Keeps the employee filter empty by default to avoid any implicit selection.

## 1.0.5
- Renomme le script SQL d'installation en `llx_timesheet_week.sql` pour garantir la création de base lors de l'activation du module. / Renames the install SQL script to `llx_timesheet_week.sql` to ensure database creation when the module is enabled.

## 1.0.4
- Assure le chargement de la librairie admin Dolibarr avant l'appel à `dolibarr_set_const` dans le compteur FH. / Ensures the Dolibarr admin library loads before calling `dolibarr_set_const` in the FH counter.

## 1.0.3
- Corrige l'initialisation du compteur FH en chargeant les librairies Dolibarr adéquates. / Fixes FH counter initialisation by loading the appropriate Dolibarr libraries.
- Sécurise les droits hiérarchiques pour lire, créer, modifier, supprimer et valider les feuilles des seuls collaborateurs gérés. / Secures hierarchy rights to read, create, update, delete and validate only managed employees' timesheets.
- Restreint la liste hebdomadaire aux salariés autorisés et ajoute des filtres compatibles Multicompany. / Restricts the weekly list to authorised employees and adds Multicompany-compatible filters.
- Limite le filtre salarié aux collaborateurs visibles par l'utilisateur et respecte le périmètre Multicompany. / Limits the employee filter to collaborators visible to the user and honours the Multicompany scope.
- Protège l'endpoint AJAX contre les mises à jour hors périmètre hiérarchique avec un retour localisé. / Protects the AJAX endpoint against out-of-scope updates with a localised response.
- Corrige l'affichage en renvoyant une erreur JSON cohérente lors d'un refus de permission. / Fixes the display by returning a consistent JSON error when permission is denied.
- Déclenche la vérification d'accès dès le chargement de la liste pour stopper immédiatement les utilisateurs non autorisés. / Triggers the access check as soon as the list loads to stop unauthorised users immediately.
- Corrige l'affichage des photos et statuts utilisateurs dans les listes, filtres et formulaires en respectant le périmètre hiérarchique. / Fixes user pictures and statuses within lists, filters and forms while respecting the managerial scope.
- Masque l'identifiant interne dans le filtre salarié pour un rendu aligné sur Dolibarr. / Hides the internal ID in the employee filter for a Dolibarr-aligned rendering.
- Corrige le filtre salarié pour éviter les erreurs SQL tout en respectant le périmètre visible. / Fixes the employee filter to prevent SQL errors while respecting the visible scope.
- Évite le double affichage des menus lors d'un refus de permission sur la fiche hebdomadaire. / Prevents double menu rendering when the weekly card access is denied.
- Affiche les avatars des salariés et validateurs sur la fiche hebdomadaire pour un rendu cohérent. / Displays employee and validator avatars on the weekly card for a consistent rendering.

## 1.0.2
- Corrige un problème dans les options de partage du module "Multicompany". / Fixes an issue in the "Multicompany" module sharing options.
- Repositionne les totaux correctement. / Correctly repositions totals.
- Inversion de position de "Nouvelle Feuille d'heure" et "Liste" dans le menu gauche. / Swaps the position of "New Timesheet" and "List" in the left menu.
- Le tableau du PDF de synthèse occupe désormais toute la largeur imprimable pour une meilleure lisibilité. / Summary PDF table now spans the full printable width for improved readability.
- Ajoute les entêtes et pieds de page standards à chaque page du PDF de synthèse et garantit que le premier tableau débute dès la première page. / Adds standard headers and footers to every summary PDF page and ensures the first table starts on the opening page.
- Remonte le pied de page du PDF de synthèse pour réduire la marge basse et améliorer la lisibilité. / Raises the summary PDF footer to reduce the bottom margin and improve readability.
- Garantit que le contenu du PDF de synthèse reste entre l'entête et le pied de page sur chaque feuille. / Ensures the summary PDF content stays between the header and footer on every sheet.
- Corrige un problème pouvant masquer les tâches clôturées dans les Fiches passées. / Fix an issue that could hide closed tasks in passed timesheet.

## 1.0.1

- Affichage complet des jours de la semaine sur la feuille hebdomadaire grâce aux nouvelles traductions. / Full display of weekdays on the weekly sheet thanks to new translations.
- Alignement vertical des cellules de jours, zones, paniers, temps et totaux pour une lecture homogène. / Vertical alignment of day, zone, meal, time and total cells for consistent readability.
- Alignement centré (horizontal et vertical) de toutes les cellules de saisie du jour au total pour une grille plus lisible. / Centered alignment (horizontal and vertical) of every entry cell from day to total for a more readable grid.

## 1.0

- Initial version. / Initial version.
- Ajout du statut "Scellée" / "Sealed" et des permissions associées. / Added "Sealed" status and associated permissions.
- Ajout des compteurs de zones et de paniers dans l'entête des feuilles hebdomadaires. / Added zone and meal counters to weekly timesheet headers.
- Recalcul automatique des compteurs de zones et de paniers à chaque enregistrement d'une feuille hebdomadaire. / Automatic recalculation of zone and meal counters at each weekly timesheet save.
- Affichage des compteurs de zones et de paniers dans la liste des feuilles hebdomadaires. / Display of zone and meal counters in the weekly timesheet list.
- Ligne de total dans la liste hebdomadaire pour additionner heures, heures supplémentaires, zones et paniers, plus affichage de la date de validation. / Total row in weekly list to sum hours, overtime, zones and meals, plus validation date display.
- Affichage du libellé "Zone" devant chaque sélecteur quotidien. / Display of "Zone" label before each daily selector.
- Ajout de la traduction "Meals" en "Repas". / Added translation "Meals" to "Repas".
- Affichage des jours de la semaine en toutes lettres avec leur traduction complète. / Display of weekdays in full letters with complete translation.
- Ajout du script de mise à jour SQL (`sql/update_all.sql`) pour créer les compteurs hebdomadaires sur les données existantes. / Added SQL update script (`sql/update_all.sql`) to create weekly counters on existing data.
- Redirection automatique vers la feuille existante en cas de création en doublon. / Automatic redirect to the existing sheet when attempting a duplicate creation.
- Ajout d'un accès rapide à la création de feuille d'heures via le menu supérieur. / Added quick access to timesheet creation via the top menu.
- Compatibilité Multicompany pour partager les feuilles de temps et leur numérotation. / Multicompany compatibility to share weekly timesheets and numbering sequences.
- Inscription et retrait automatiques de la configuration Multicompany lors de l'activation/désactivation du module. / Automatic registration and cleanup of the Multicompany configuration on module enable/disable.
- Affichage de l'entité dans la liste et la fiche lorsqu'on utilise Multicompany, avec badge natif sous la référence en cas d'entité différente. / Display entity details on list and card when using Multicompany, with a native badge under the reference if a different entity.
- Harmonisation du filtre de semaine avec celui de la fiche via le sélecteur ISO. / Harmonized week filter with the card using the ISO selector.
- Passage du filtre de semaine en multi-sélection pour regrouper plusieurs périodes dans la liste. / Week filter upgraded to multi-select to group several periods in the list.
- Sécurisation des requêtes SQL sur les feuilles et lignes par entité pour Multicompany. / Secured timesheet and line SQL queries with entity scoping for Multicompany.
- Filtre Multicompany de l'environnement aligné sur le multiselect natif dans la liste. / Multicompany environment filter aligned with the native multiselect in the list.
- Réorganisation des options de partage Multicompany pour séparer les feuilles et la numérotation avec les pictogrammes adaptés. / Reorganised Multicompany sharing options to separate sheets and numbering with adapted pictograms.
- Inversion des couleurs des statuts "Scellée" et "Refusée" pour reprendre les repères Dolibarr. / Swapped colors of "Sealed" and "Refused" statuses to match Dolibarr visual cues.
- Refonte de la page de configuration en suivant le modèle DiffusionPlans pour harmoniser la gestion des masques de numérotation et des modèles PDF avec Dolibarr. / Setup page redesigned following the DiffusionPlans model to harmonize numbering masks and PDF templates management with Dolibarr.
- Activation des masques de numérotation via des commutateurs Dolibarr natifs. / Numbering masks activated through native Dolibarr switches.
- Ajout d'un onglet « À propos » récapitulant version, éditeur et ressources du module. / Added an « About » tab listing version, publisher and module resources.
- README bilingue (FR/EN) entièrement mis à jour. / Fully refreshed bilingual (FR/EN) README.
- Notification d'approbation en français corrigée pour utiliser l'accent « approuvée » sans entité HTML. / French approval notification updated to use the plain "approuvée" accent instead of an HTML entity.
