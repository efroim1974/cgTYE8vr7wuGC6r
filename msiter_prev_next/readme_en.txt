Installation
============
1. Copy the module folder to the `modules/custom/` directory of your site.
2. Go to "Extend" (/admin/modules) and enable the "Msiter: Previous-Next Buttons" module.
3. Go to "Structure" -> "Block layout" (/admin/structure/block).
4. Click "Place block" next to the "Previous & Next buttons" block in the desired region.
5. (Optional) Configure which content types should display the block.
6. Click "Save block".

Architecture:
This module uses a Block Plugin approach (Drupal 10.3+/11 best practice)
instead of hook-based entity extra fields. Benefits:
- Placement via UI
- Per-block configuration
- Full Dependency Injection
- Automatic block-level caching

Note:
Navigation is built based on the content creation date (the 'created' field).
On desktop: the "Newer" button is on the LEFT, the "Older" button is on the RIGHT.
On mobile: the "Older" button appears on TOP, the "Newer" button appears BELOW.

Requirements:
- Drupal 10.3+ or Drupal 11
- PHP 8.1+

Localization:
Russian translation is available in the `translations/ru.po` file.
To install it, place the file in `translations/` directory of your site or import it via the Interface Translation module (/admin/config/regional/translate/import).