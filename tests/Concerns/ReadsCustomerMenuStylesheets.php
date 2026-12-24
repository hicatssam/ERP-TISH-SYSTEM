<?php

namespace Tests\Concerns;

trait ReadsCustomerMenuStylesheets
{
    /** A menu template with each merged stylesheet replaced by the files it contains, in order. */
    private function menuTemplate(string $view): string
    {
        $bundles = json_decode(file_get_contents(resource_path('css/customer-menu-bundles.json')), true);

        return preg_replace_callback(
            "/@include\\('customer-menu\\.partials\\.css', \\['bundle' => '([\\w-]+)'\\]\\)/",
            fn (array $match): string => implode("\n", $bundles[$match[1]]['files']),
            file_get_contents(resource_path("views/customer-menu/{$view}.blade.php"))
        );
    }
}
