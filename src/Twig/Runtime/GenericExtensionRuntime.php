<?php

declare(strict_types=1);

namespace Siganushka\GenericBundle\Twig\Runtime;

use Twig\Extension\RuntimeExtensionInterface;

class GenericExtensionRuntime implements RuntimeExtensionInterface
{
    public function highlight(string $subject, string $search, string $class = 'text-danger'): string
    {
        $search = trim($search);
        if ('' === $search) {
            return htmlspecialchars($subject, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
        }

        $pattern = preg_quote($search, '/');
        $parts = preg_split("/({$pattern})/ui", $subject, -1, \PREG_SPLIT_DELIM_CAPTURE);
        if (false === $parts) {
            return htmlspecialchars($subject, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
        }

        $escapedClass = htmlspecialchars($class, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
        $result = '';
        foreach ($parts as $index => $part) {
            $escapedPart = htmlspecialchars($part, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
            $result .= 1 === ($index % 2)
                ? \sprintf('<strong class="%s">%s</strong>', $escapedClass, $escapedPart)
                : $escapedPart;
        }

        return $result;
    }
}
