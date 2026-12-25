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

    /**
     * The full source of a menu page: its template with the styles and scripts
     * that live in their own files put back where the page loads them.
     */
    private function menuPage(string $view): string
    {
        $bundles = json_decode(file_get_contents(resource_path('css/customer-menu-bundles.json')), true);
        $source = preg_replace_callback(
            "/@include\\('customer-menu\\.partials\\.css', \\['bundle' => '([\\w-]+)'\\]\\)/",
            fn (array $match): string => implode("\n", array_map(
                fn (string $file): string => str_starts_with($file, 'view-')
                    ? "<style>\n".file_get_contents(public_path("assets/css/customer-menu/{$file}")).'</style>'
                    : "<link rel=\"stylesheet\" href=\"{$file}\">",
                $bundles[$match[1]]['files']
            )),
            // The stylesheet of a part is linked by the pages that use it.
            implode("\n", array_map(
                fn (string $name): string => "@include('customer-menu.partials.css', ['bundle' => '{$name}'])",
                array_keys(array_filter($bundles, fn (array $bundle): bool => ($bundle['view'] ?? '') === $view))
            ))
            .file_get_contents(resource_path("views/customer-menu/{$view}.blade.php"))
        );

        return preg_replace_callback(
            "/@include\\('customer-menu\\.partials\\.js', \\['script' => '(view-[\\w-]+)'(?:\\]\\)|, 'pageKey' => '\\w+', 'pageData' => \\[\\n(.*?)\\n\\s*\\]\\]\\))/s",
            fn (array $match): string => ($match[2] ?? '')."\n<script>\n"
                .file_get_contents(public_path("assets/js/customer-menu/{$match[1]}.js")).'</script>',
            $source
        );
    }
}
