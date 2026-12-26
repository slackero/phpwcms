<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

/**
 * Check whether a stored template name is one of the removed BS5 content
 * part templates.
 */
function r569_is_obsolete_template(mixed $name): bool
{
    static $obsolete = [
        'BS5.tmpl' => true,
        'BS5-Accordion.tmpl' => true,
        'BS5-Cards.tmpl' => true,
        'BS5-Carousel.tmpl' => true,
        'BS5-Grid.tmpl' => true,
        'BS5-Inline.tmpl' => true,
        'BS5-ListGroup.tmpl' => true,
        'BS5-Tabs.tmpl' => true,
    ];

    return is_string($name) && isset($obsolete[$name]);
}

/**
 * Clear obsolete serialized template selections for a content part type.
 *
 * @param array<string, mixed> $form
 */
function r569_clean_content_form(int $type, array &$form): bool
{
    static $template_keys = [
        8 => ['alink_template'],
        18 => ['template'],
        22 => ['template'],
        26 => ['template'],
        27 => ['faq_template'],
        50 => ['tmpl'],
        51 => ['template'],
    ];

    $changed = false;
    foreach ($template_keys[$type] ?? [] as $key) {
        if (isset($form[$key]) && r569_is_obsolete_template($form[$key])) {
            $form[$key] = '';
            $changed = true;
        }
    }

    return $changed;
}

/**
 * Revision 569:
 * - All shipped template/inc_cntpart/.../BS5*.tmpl files were removed in the
 *   template set cleanup. Existing content part and article summary rows can
 *   still store one of these obsolete file names and then miss the active set
 *   fallback.
 * - Clear obsolete BS5 content part template selections and reset article
 *   summary list/full selections to the default template so the active set
 *   resolves its fallback again.
 *
 * @return bool
 */
function phpwcms_revision_r569(): bool
{
    $status = true;
    $changed_content = 0;
    $changed_articles = 0;

    $rows = _dbQuery(
        'SELECT acontent_id, acontent_type, acontent_template, acontent_form FROM ' . DB_PREPEND . 'articlecontent '
        . "WHERE acontent_template LIKE 'BS5%' OR acontent_form LIKE '%BS5%'"
    );
    if (!is_array($rows)) {
        return false;
    }

    foreach ($rows as $row) {
        $id = (int)($row['acontent_id'] ?? 0);
        if ($id <= 0) {
            continue;
        }

        $update = [];
        if (!empty($row['acontent_template']) && r569_is_obsolete_template($row['acontent_template'])) {
            $update['acontent_template'] = '';
        }

        $form = @unserialize((string)($row['acontent_form'] ?? ''), ['allowed_classes' => false]);
        if (is_array($form) && r569_clean_content_form((int)($row['acontent_type'] ?? 0), $form)) {
            $update['acontent_form'] = serialize($form);
        }

        if (!$update) {
            continue;
        }

        if (_dbUpdate('articlecontent', $update, 'acontent_id=' . $id)) {
            $changed_content++;
        } else {
            $status = false;
        }
    }

    $articles = _dbQuery(
        'SELECT article_id, article_image FROM ' . DB_PREPEND . 'article WHERE article_image LIKE ' . _dbEscape('%BS5%')
    );
    if (!is_array($articles)) {
        return false;
    }

    foreach ($articles as $row) {
        $id = (int)($row['article_id'] ?? 0);
        if ($id <= 0) {
            continue;
        }

        $image = @unserialize((string)($row['article_image'] ?? ''), ['allowed_classes' => false]);
        if (!is_array($image)) {
            continue;
        }

        $changed = false;
        foreach (['tmpllist', 'tmplfull'] as $key) {
            if (isset($image[$key]) && r569_is_obsolete_template($image[$key])) {
                $image[$key] = 'default';
                $changed = true;
            }
        }

        if (!$changed) {
            continue;
        }

        if (_dbUpdate('article', ['article_image' => serialize($image)], 'article_id=' . $id)) {
            $changed_articles++;
        } else {
            $status = false;
        }
    }

    if ($changed_content > 0 || $changed_articles > 0) {
        $parts = [];
        if ($changed_content > 0) {
            $parts[] = 'cleared obsolete BS5 templates in ' . $changed_content . ' content part row' . ($changed_content === 1 ? '' : 's');
        }
        if ($changed_articles > 0) {
            $parts[] = 'reset article summary selections in ' . $changed_articles . ' article row' . ($changed_articles === 1 ? '' : 's') . ' to default';
        }
        $GLOBALS['phpwcms']['revision_return'] = 'Updated template selections: ' . implode('; ', $parts) . '.';
    }

    return $status;
}
