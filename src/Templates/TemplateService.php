<?php

declare(strict_types=1);

namespace Emam\WhatsappManager\Templates;

interface TemplateService
{
    /**
     * Get all templates from the provider.
     *
     * @param int $limit
     * @return array
     */
    public function getTemplates(int $limit = 100): array;

    /**
     * Create a new template.
     *
     * @param string $name
     * @param string $category (MARKETING, UTILITY, AUTHENTICATION)
     * @param string $language
     * @param array $components
     * @return array Response from provider
     */
    public function createTemplate(string $name, string $category, string $language, array $components): array;

    /**
     * Delete a template by name.
     *
     * @param string $name
     * @return bool
     */
    public function deleteTemplate(string $name): bool;
}
