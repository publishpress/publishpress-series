The format is based on [Keep a Changelog](http://keepachangelog.com/) and this project adheres to [Semantic Versioning](http://semver.org/).

[3.2.1] - 09 Dec, 2026

* Added: "Order by title" button in Order Tools on the Series Order screen, with natural sorting so "Chapter 2" comes before "Chapter 10" #1303
* Added: Search box and a published-posts filter on the Manage Series screen #1294
* Added: Unpublish Series box on the Publish Series screen, as the FAQ describes. Unpublished posts keep their series order #1310
* Changed: The Classic Editor Series box loads 20 series at a time, searches all series as you type and has a "Load more series" button, so it stays fast on sites with many series #1298
* Changed: On the Series screen the Move up and Move down buttons are in their own Move column. The Description and ID columns are hidden by default and can be shown in Screen Options #1296 #1297
* Changed: Update terser and cross-spawn, and rebuild the JavaScript files #1308 #1309
* Fixed: The Series Table of Contents widget could not be saved again after the first save #1292
* Fixed: Reordering series on page 2 or later reused the order numbers of page 1 #1306
* Fixed: Move up and Move down buttons appeared in the checkbox column on the Series and Series Categories screens #1304
* Fixed: The Manage Series table had no row toggle on small screens, so its links could not be reached #1290
* Fixed: Series MCP abilities offered no block or post type choices when another plugin loaded the Abilities registry early #1301

[3.2.0] - 12 Nov, 2026

* Added: Private MCP abilities for PublishPress Hub to read and manage series, Series Categories, post membership and order, layouts and settings, with the same permissions as the Series screens #1272
* Added: Post List Box option to show the posts before and after the current post when the number of items is limited #1276
* Changed: Accessibility improvements for WCAG 2.2 AA (VPAT 2.5): the current post and series navigation are announced to screen readers, Move up and Move down buttons for ordering series and series posts, focus styles, labels, tooltips and settings page structure #1267
* Changed: The Series Order screen shows the post date. Categories and Tags are hidden by default and can be shown in Screen Options #1275
* Changed: Add the changelog to readme.txt #1186
* Changed: Update qs from 6.16.0 to 6.16.1 and follow-redirects from 1.16.1 to 1.16.2, and rebuild the JavaScript files #1273 #1274
* Fixed: Editors get the manage_publishpress_series capability on new installs, and once on upgrade #1266
* Fixed: Invalid sitemap lastmod dates for Series Categories in All in One SEO #876
* Fixed: Series boxes are no longer added to posts embedded in another post's content #745
* Fixed: The Series Table of Contents widget no longer loses its selected series on save #1270
* Fixed: "Cannot redeclare to_int()" fatal error when several series are updated in one request #1268
* Fixed: Fatal error when another plugin applies the_title without a post ID #1284

[3.1.5] - 27 Oct, 2026

* Added: Add search, a part number filter and pagination to the Series Order screen #1231
* Added: Add Order Tools to the Series Order screen to order posts by publication date, oldest or newest first #1236
* Added: Add a search box to the Series Categories list on the Series edit screen #1233
* Added: Add top, right, bottom and left padding and margin controls for Post Details #1245
* Changed: Add the Series boxes after table of contents plugins read the post content, so tables of contents no longer list Series headings or appear inside the Post List Box. Content that other plugins add to the post after the Series boxes (filter priority 13 to 10050) now appears above a Series box placed at the bottom of the post #1242
* Changed: "Update Order" on the Series Order screen only changes the posts on the current page and leaves posts without a part number unnumbered. Saving without changes no longer renumbers posts #1231
* Changed: On multisite, only Super Admins can change "Delete all PublishPress Series data" and the setting applies to the whole network #1230
* Changed: Rename the Post Details archive option to "Hide on archive screens" and explain what it hides #1232
* Changed: Improve the accessibility of admin fields, links, images and Series featured images #1234 #1250
* Changed: Set the options autoload values, build admin URLs with admin_url() and set up Series on new multisite sites #1235
* Changed: Increase the minimum required PHP version to 8.2
* Changed: Add a workflow that builds the plugin zip from any branch or pull request #1251
* Changed: Update axios from 1.19.0 to 1.20.0, follow-redirects from 1.16.0 to 1.16.1 and source-map-js from 1.2.1 to 1.2.2, and rebuild the JavaScript files #1252 #1254 #1257
* Changed: Update postcss-selector-parser from 7.1.4 to 7.1.6 (development) #1253
* Changed: Update publishpress/pimple-pimple from 3.5.0.10 to 3.5.0.11
* Fixed: Show the correct series title and link in each Post List Box when a post is in more than one series #1261
* Fixed: Update the Series post counts and part numbers when a post is published, unpublished or trashed #1244
* Fixed: The Series widget Include and Exclude options #1243
* Fixed: Deleting the plugin removes the Series data when "Delete all PublishPress Series data" is on #1230
* Fixed: Updates to the Series settings made by code no longer fail with "The link you followed has expired" #1259
* Fixed: Verify TLS certificates in license requests and harden cache keys and output escaping #1237
* Fixed: A clean JavaScript build no longer drops the admin script from assets/dist

[3.1.4] - 14 Sep, 2026

* Added: Add Gutenberg blocks for Post List Boxes, Post Details, Post Navigation, and Series List #1198
* Changed: Improve the accessibility of Series admin controls, tabs, tooltips, dynamic updates, dialogs, and text contrast #1204 #1205 #1206 #1207 #1208 #1209 #1210
* Changed: Allow post-level HTML, including `<hr>`, in Series descriptions #1199
* Changed: Increase the minimum required PHP version to 7.4 #1197
* Fixed: Assign the correct Series order to new published and private posts #1187
* Fixed: Correct the Post List Box preview order and layout editor tabs #1189 #1190 #1191
* Fixed: Correct the footer layout on the Publish or schedule posts screen #1188
* Fixed: Require authorization and validated input for Series management, layout, upgrade, and sorting requests #1185 #1203 #1216
* Fixed: Hide series-wide Publish Series controls from unauthorized users #1203

[3.1.3] - 17 Aug, 2026

* Added: Add a welcome panel with the first steps for new users #1170
* Added: Add a Dependabot triage workflow #1145
* Changed: Add a description to each setting in the editor #1150
* Changed: Indent the sub-settings below their parent setting #1149
* Changed: Link the PRO badges to the Series upgrade page #1148
* Changed: Replace the use of extract() with explicit variable assignments #1153
* Changed: Refactor the ppseries_get_series_slug() function #1144 (thanks @lenasterg)
* Changed: Update the dev-workspace and the GitHub workflows #1133
* Fixed: Fatal error "Cannot redeclare ppseries_addons_settings_hooks()" #1139
* Fixed: The category filter is broken on the Add Series screen #1172
* Fixed: PHP 8.5 deprecation warnings from SplObjectStorage #1163
* Fixed: The string "Custom Template" is hard-coded and not translatable #1154
* Fixed: The top banner is missing on three screens in the Free plugin #1147
* Fixed: Improve the escaping and the sanitization in the series navigation template tags #1141
* Fixed: The series icon column upgrade fails in the database #1143 (thanks @lenasterg)

[3.1.2] - 29 Apr, 2026

* Added: Add new translation languages #1082
* Added: Migrate to shared dev-workspace #1108
* Added: Add new field to add post summary field in Post List Box #1116
* Changed: Update readme file #1111
* Changed: Disable Excerpt in default box #1115
* Fixed: Translation warning in WordPress admin #1117

[3.1.0] - 09 Mar, 2026

* Added: Add a "No Series" option in bulk edit #1016
* Added: Add a default Series categories template and add a fallback to theme template #1020
* Added: Add new field to link the title in Post List Box and Post Navigation #1022
* Added: Allow user to change slug for Series Categories #1034
* Added: Add new field Series order number in Post List box #1037
* Added: Use new PublishPress translation library for translation system #1043
* Fixed: Updated the relative URL in Post List Box #1023
* Fixed: Added missing text domain #1024 (thanks @DAnn2012)
* Fixed: Fixed text domain in Post Navigation #1025 (thanks @DAnn2012)
* Fixed: Add path for localization files #1026 (thanks @DAnn2012)
* Fixed: Fixed functions in Post List Box Admin UI #1027 (thanks @DAnn2012)
* Fixed: Navigation cannot be clicked in Post Navigation #1047
* Changed: Update PublishPress Review library #1040
* Changed: Update PublishPress EDD Updated library #1039
* Changed: Refactor the settings page #1021

[3.0.0] - 12 Feb, 2026

* Changed: Restructured Pro plugin to include Free as Composer dependency
* Changed: Pro now extends Free functionality via hooks instead of code duplication

[2.17.1] - 10 Dec, 2025

* Fixed: Patch for XSS Vulnerability

[2.17.0] - 19 Nov, 2025

* Added: Series Post Navigation editor #998
* Added: Add a View link from the Series Order screen #984
* Added: Add a checkbox to migrate terms to new taxonomies
* Fixed: Border color does not match on Post List Box
* Update: ES-FR-IT Translation #1002

[2.16.0] - 29 Oct, 2025

* Added: Series Post Details editor #969
* Fixed: Resolve PHP warning on Post List Box editor #944
* Fixed: Custom template on Post List Box not working #948
* Fixed: Fix domain in some strings (credit @DAnn2012)
* Changed: Increase shortcode size on Post List Box #951
* Changed: Remove description, image, order on series creation #949
* Changed: Remove shortcode link in Post List Box editor #954
* Changed: Allow to choose different fallback featured image #953

[2.15.0] - 12 Sep, 2025

* Added: New Post List Box Editor #933
* Changed: Remove Old translation file #912
* Changed: Remove "Bulk Actions" from Series Order #660
* Changed: Update promo banner using new style #915
* Changed: Clean up "Series" screen whitespace #940
* Changed: Enable Multiple Series by default #937
* Changed: Update "Templates" tab #939
* Fixed: Bulk edit is not available for Series on custom post type #731
* Fixed: Excerpt not returned on single series post #897
* Fixed: Missing translationg strings in Series Free #879
* Fixed: Only public post type to show #730
* Fixed: Scheduled posts publish with no part, #821
* Fixed: Update banner library #914

[2.14.0] - 14 Jul, 2025

* Added: New Promo for Pro version #901
* Fixed: Function _load_textdomain_just_in_time #900
* Fixed: Warning when SiteOrigin active #866
* Fixed: Hide the metabox if there are no Series #902
* Fixed: Hide Filter on CPT #875

[2.13.0] - 19 Feb, 2025

* Fixed: WordPress database error on install, #831
* Fixed: Undefined variable $current_post_id, #877
* Fixed: PHP Warning Undefined array key "post_series", #865
* Fixed: Deprecated message on EDD Vendor, #878
* Update: Update WordPress Reviews library to 1.1.20, 860

[2.12.0] - 17 Aug, 2023

* Changed: Replaced Pimple library with a prefixed version of the library to avoid conflicts with other plugins;
* Changed: Replaced Psr/Container library with a prefixed version of the library to avoid conflicts with other plugins;
* Changed: Change min PHP version to 7.2.5. If not compatible, the plugin will not execute;
* Changed: Change min WP version to 5.5. If not compatible, the plugin will not execute;
* Changed: Updated internal libraries to latest versions;
* Changed: Refactor some occurrences of "plugins_loaded" replacing it by a new action: "plublishpress_<name>_loaded" which runs after the requirements and libraries are loaded, but before the plugin is initialized;

[2.11.5] - 20 Jul, 2023

* Update: Allow users to re-order drafts series, #815
* Update: Add series metabox order settings, #814
* Update: Add series upgrade action button to settings, #810
* Fixed: Scheduled posts publish with no part, #821
* Update: Small text change for migration, #816
* Update: French translation update for Series Free - June 2023, #812
* Update: ES-IT Translation updates June 2023, #809
* Update: Series PRO ES-FR-IT Translation Updates July 2023, #825

[2.11.4] - 15 Jun, 2023

* Update: Remove auto series part feature
* Fixed: Series Order is broken with Multiple Series, #774
* Fixed: Editing Series order not updating, #746
* Fixed: Navigation is broken by draft posts, #783
* Update: Remove unpublished series parts in frontend, #782
* Fixed: Text in missing for Multiple Series, #773
* Fixed: Add a link to Manage Series if no series are available, #728
* Fixed: Remove the banner for Blocks, #770

[2.11.2] - 23 May, 2023

* Update: Fix issue with [2.10.1]  and re-release update with below changes:

* Update: Added new token %post_title_short% and %post_title_short_linked%, #523
* Fixed: %post_title_list_short% not working, #523
* Fixed: Broken Post list display for series box style, #691
* Fixed: Classic Widget "Series Table of Content" sorting not working, #715
* Fixed: Taxonomy change not working, #701
* Fixed: Invalid form control with name=’series_part[0]’ is focusable when series part is disabled, #694
* Fixed: PHP Warning error in server log, #693
* Update: Add 'category_ids' and 'series_ids' parameters to [series_post_categories], #709
* Fixed: Sorting series is not working for [series_toc] shortcode, #696
* Fixed: Series Order not working for multiple series, #706
* Fixed: Manual series part not working when Automatic Numbering is enabled, #702
* Update: Series-[2.10.0] -ES-IT_TranslationUpdate-5_October2022, #665


[2.11.1] - 18 May, 2023

* Update: Rollback 2.11.0

[2.11.0]  - 18 May, 2023

* Changed: Replaced Pimple library with a prefixed version of the library to avoid conflicts with other plugins;
* Changed: Replaced Psr/Container library with a prefixed version of the library to avoid conflicts with other plugins;
* Changed: Change min PHP version to 7.2.5. If not compatible, the plugin will not execute;
* Changed: Change min WP version to 5.5. If not compatible, the plugin will not execute;
* Changed: Updated internal libraries to latest versions;

[2.10.1] - 04 Jan, 2023

* Update: Added new token %post_title_short% and %post_title_short_linked%, #523
* Fixed: %post_title_list_short% not working, #523
* Fixed: Broken Post list display for series box style, #691
* Fixed: Classic Widget "Series Table of Content" sorting not working, #715
* Fixed: Taxonomy change not working, #701
* Fixed: Invalid form control with name=’series_part[0]’ is focusable when series part is disabled, #694
* Fixed: PHP Warning error in server log, #693
* Update: Add 'category_ids' and 'series_ids' parameters to [series_post_categories], #709
* Fixed: Sorting series is not working for [series_toc] shortcode, #696
* Fixed: Series Order not working for multiple series, #706
* Fixed: Manual series part not working when Automatic Numbering is enabled, #702
* Update: Series-[2.10.0] -ES-IT_TranslationUpdate-5_October2022, #665


[2.10.0] - 04 Oct, 2022

* Feature: Add Series and Series Group re-order field with term drag and drop feature #584
* Feature: Add series order link to series and new post selected series #612
* Feature: Add series Groups(Categories) overview page shortcode [publishpress_series_categories] #591
* Feature: Add search box to series metabox #239
* Feature: Add settings to limit series meta display to single page only #588
* Fixed: Only allow valid numbers in series part input #634
* Update: Set series part if empty irrespective of Automatic Numbering settings #636
* Feature: Add filter, search and pagination to "Publish Series" screen #510
* Update: Enable "Show "Series Part"" by default #617
* Fixed: Font styles and font sizes inconsistency on 'Series Table of Contents' widget page #604
* Fixed: Syntax Error on 'Edit Series' page #607
* Update: Simplify the Publish Series screen #614
* Update: Change the menu links inside Series #615
* Fixed: TOC template header and footer deprecated in FSE themes #623
* Fixed: Groups template header and footer deprecated in FSE themes #416
* Fixed: Series taxonomy template header and footer deprecated in FSE themes #409
* Feature: Add "Series Groups" into a Free feature #613
* Fixed: Remove new taxonomy metabox #595
* Fixed: Float left for next post navigation #586
* Update: Series-Translation updates for Spanish July 21 #578
* Update: Series-Translation updates for French-Spanish-Italian #567
* Update: Remove "Create as unpublished"? #655
* Fixed: Series link in "Posts" table doesn't go anywhere #651

[2.9.2] - 12 Jul, 2022

* Fixed: Problem with series navigation and List #568
* Fixed: Define plugin addon path from primary plugin file to fix include error #570

[2.9.1] - 06 Jul, 2022

* Feature: Added series Table of Content shortcode [publishpress_series_toc], #559
* Update: Disable automatic numbering for new installs #515
* Fixed: %post_date% doesn't work #525
* Fixed: Exclude trash post from publish series "Unpublish all" #527
* Fixed: Small cleanup for "Publish Series" box #497
* Added: New Free vs Pro library #529
* Fixed: Multiple "No Series" in Quick Edit when no series is available #538
* Fixed: Issue with "Update Order" when posts are unpublished #528
* Added: Add a Promo for PublishPress Blocks #541
* Fixed: Issue with scheduled posts and part #552
* Update: Show "Post status" instead of "Last Modified" on the publish series screen #553
* Update: Updated translations #560
* Update: Translation check #557
* Fixed: Error in PHP 5.6.39 #535

[2.9.0] .1- 17 May, 2022

* Fixed: Series not enable in rest api #531

[2.9.0] - 21 Apr, 2022

* Fixed: Better way to re-order posts in a series #377
* Fixed: Improved publish Series display #494
* Fixed: Include a sidebar for Pro #462
* Fixed: Small warning about plain permalinks #496
* Fixed: Update "Series Groups" Menu title #495
* Fixed: Remove publish series menu promo from series menu #498
* Fixed: Re-numbering of posts within the series #477
* Fixed: Publish Series screen in Free version #478

[2.8.2] - 12 Apr, 2022

* Fixed: Issue with series menu permission #488
* Fixed: Remove lines and paddings from Series Metabox #484

[2.8.1] - 11 Apr, 2022

* Fixed: Custom Post Type Archive not working anymore #474
* Fixed: Issue with Post Title in Widget #473
* Fixed: Small changes to "Display" settings #466
* Fixed: "Series" should be "Settings" #470
* Fixed: Two issues with Series Table of Contents #465

[2.8.0] - 15 Mar, 2022

* Fixed: New theme with better design #272
* Fixed: Improved design for "Publish Series" screen #436
* Fixed: Improved design for Series overview page #309
* Fixed: Using "id="primary" for series overview page messes up with primary widget area #353
* Fixed: Improve design for Series taxonomy #395
* Fixed: PHP 8 issue in settings #400
* Fixed: Latest Series widget text #402
* Fixed: New area for Series Table of Contents #403
* Fixed: Series Meta (with excerpts): #404
* Fixed: Small text cleanup in "Display" #406
* Fixed: Improved design for Groups page #394
* Fixed: Move the "Overview" tab #405
* Fixed: Need spacing in Navigation template #418
* Fixed: Styling not working for group and toc pages #421
* Fixed: Simplify the metabox #408
* Fixed: Series Post List Post Title (unpublished) Template: #401
* Fixed: Issue with "the_content" hook #306
* Fixed: Move series order to overview section #424
* Fixed: Disable Series Free when Series Pro is installed #440
* Fixed: "Publish Series" feature only works with "Pending Review" #437
* Fixed: Using "Publish posts in series" produces a 0 for part number #454
* Fixed: Scheduled posts marked with no Part #452
* Fixed: Consistent design for Settings #434
* Fixed: Move series "Add New" metabox to html #433

[2.7.5] - 07 Feb, 2022

* Fixed: Stop automatic re-numbering of posts within the series #376
* Fixed: WPDebug shows a bunch of errors in the Settings #381
* Fixed: Notice: Undefined index: series_custom_base #380
* Fixed: Problem with Series Post List box and %series_part% #382

[2.7.4] - 20 Jan, 2022

* Fixed: Series option update message

[2.7.3] - 20 Jan, 2022

* Fixed: HTML tags being stripped when saving #362
* Fixed: PHP Warning: Undefined array key #354
* Fixed: Design for boxes is missing #352
* Fixed: Issue with translation string #366
* Fixed: Updated Italian, Spanish and French translations #361
* Fixed: Issues with new series layout #360
* Fixed: Don't override taxonomy template when layout is default #349



[2.7.2] - 05 Jan, 2022

* Fixed: Make text easier to read #348
* Fixed: Overview page layout description #346
* Fixed: Don't override taxonomy template when layout is default #349
* Fixed: Add capability check for saving options
* Fixed: Santize all form entries
* Fixed: Add and validate all form nonce

[2.7.1] - 09 Dec, 2021

* Fixed: PHP notices from the widget #303
* Fixed: Visual bug with the "Series Taxonomy" choice #312
* Fixed: Deprecated notices #307
* Added: Capability to access the "Series" menu #313
* Fixed: "Show Series Table Of Content" setting is broken in widget #308
* Added: Allow users to customize buttons #311
* Added: "Click to view" for "Series Table of Contents URL" #320
* Added: Add series group template to PRO version group addon #202
* Fixed: Sidebar warning for theme without sidebar.php on custom template #335
* Fixed: Improved design for Series overview page #309
* Added: Bulk edit for series #338

[2.7.0] - 17 Nov, 2021

* Fixed: Clarify what HTML is allowed in templates #273
* Fixed: Update the Reviews box class #274
* Fixed: Add message to draft series without part number #261
* Feature: Added %first_post% token to series navigation #232
* Fixed: Incorrect Yoast SEO attributes for Series TOC page #82
* Added: New menu link for Series #278
* Added: Post list series limit #271
* Feature: Allow users to change the navigation, metabox or post series box position #270
* Feature: Improve the "Series Table of Content" widge #238
* Fixed: wp_serieslist_display() Not Working #287
* Fixed: Issue with Seriously Simple Podcasting plugin #87
* Fixed: PHP Notice: Trying to access array offse #298

[2.6.3] - 29 Sep, 2021

* Fixed: Fix "invalid_taxonomy" WP_Error #88
* Fixed: Append to series on action Scheduled to Published #83
* Fixed: Fix "Only variable references should be returned by reference" #89
* Fixed: Edit Series screen has bold text over-run #225
* Fixed: More clarity on "Templates" tab #226
* Fixed: Template previous button arrows are in the wrong direction and not saving #233
* Fixed: Show the ID in Manage Series #237
* Fixed: Metabox is not entirely clear with Multiple Series #229
* Fixed: Larger boxes for Templates area #236
* Feature: Allow "Table of Contents" widget to show a specified series #234
* Added: Add a review request #210
* Added: Include Italian translation #253
* Fixed: Series Grouping using categories #216

[2.6.2] - 07 Sep, 2021

* Fixed: Yoast SEO issue #206
* Fixed: Move "Reset options" to uninstall tab #208
* Fixed: Improve settings option labels #205
* Fixed: 2.6.1 is causing a JavaScript error in core #213
* Fixed: Can't add icon/image to a series #187

[2.6.1] - 02 Sep, 2021

* Fixed: More room on settings pages #183
* Fixed: Clean up for icons screen #181
* Fixed: Series page shows "No tags found." #182
* Fixed: Small design issues in metabox #160
* Fixed: Multiple series list overlays fields #188
* Fixed: Make plugin translatable #186
* Fixed: Quick Edit problem with Multiples #196
* Fixed: Changes to 'General' Settings #199
* Fixed: Formatting issues with Latest Series Widget #198

[2.6.0] - 26 Aug, 2021

* Updated: New name and remove previous sidebar branding #98
* Fixed: Clean up sidebar box in post editingg screen #99
* Fixed: Fix "Use of undefined constant SERIES_QUERYVAR" error #86
* Fixed: PHP Notice: Trying to access array offset on value of type null #117
* Fixed: Edit series error #126
* Fixed: Series settings screen cleanup #129
* Fixed: PHP Notice: Undefined index notices on settings update #144
* Fixed: PHP Notice: Trying to access array offset on value of type null on series single page #147
* Fixed: Improve CSS on frontend #162
* Fixed: Use new Media Library for series icon selection #141
* Fixed: Series TOC Widget improvements #163
* Fixed: Latest Series widget doesn't load #164
* Added: Package add-ons into Pro version #101
* Added: Add Upgrade banner for Pro version #100
* Added: Add the PublishPress Footer to free version #97

For older commits, commits see the [commit list on Github](https://github.com/publishpress/publishpress-series/commits/master) or the [release tags](https://github.com/publishpress/publishpress-series/releases). You can also view the [closed milestones on github](https://github.com/publishpress/publishpress-series/milestones?state=closed) to see what changed within a release.
