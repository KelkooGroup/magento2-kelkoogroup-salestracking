<?php
/**
 * Kelkoo Group Sales Tracking - official Magento module.
 *
 * @author    Kelkoo Group
 * @copyright Kelkoo Group
 * @license   https://opensource.org/licenses/OSL-3.0 Open Software License version 3.0
 */

declare(strict_types=1);

namespace KelkooGroup\SalesTracking\Test\Unit\ViewModel;

use Magento\Framework\View\Helper\SecureHtmlRenderer;
use PHPUnit\Framework\TestCase;

/**
 * A SecureHtmlRenderer mock rendering tags plainly, recording each renderTag() call.
 */
trait SecureHtmlRendererStub
{
    /**
     * @var array<int, array{0: string, 1: array<string, string>, 2: ?string, 3: bool}>
     */
    private array $renderedTags = [];

    /**
     * The renderer mock.
     *
     * @return SecureHtmlRenderer
     */
    private function secureHtmlRenderer(): SecureHtmlRenderer
    {
        /** @var TestCase $this */
        $renderer = $this->createMock(SecureHtmlRenderer::class);
        $renderer->method('renderTag')->willReturnCallback(
            function (string $tag, array $attributes, ?string $content = null, bool $textContent = true): string {
                $this->renderedTags[] = [$tag, $attributes, $content, $textContent];
                $html = '<' . $tag;
                foreach ($attributes as $name => $value) {
                    $html .= ' ' . $name . '="' . htmlspecialchars($value) . '"';
                }
                return $html . '>' . $content . '</' . $tag . '>';
            }
        );

        return $renderer;
    }
}
