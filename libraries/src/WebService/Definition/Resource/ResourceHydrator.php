<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\WebService\Definition\Resource;

use Joomla\CMS\Log\Log;
use Joomla\CMS\WebService\Definition\Attribute\Property\CustomFields;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Hidden;
use Joomla\CMS\WebService\Definition\Attribute\Resource\AdditionalProperties;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldProviderInterface;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldValues;
use Joomla\CMS\WebService\Operation\OperationType;

/**
 * Hydrates typed resources whilst preserving operation-specific presence semantics.
 *
 * Create hydration keeps declared defaults. Update hydration unsets every declared property first, so an omitted
 * property remains uninitialised whilst an explicit null value remains distinguishable.
 *
 * Hydration is tolerant: a property that is unknown, hidden for the operation or that cannot be converted to its
 * declared type is skipped and logged to the "webservices" category instead of failing the whole resource. Writing a
 * guarded property is the exception: it throws, so the client learns that its input was rejected. Plain classes used
 * as property types, such as an article's images, are hydrated like resources.
 *
 * @since  __DEPLOY_VERSION__
 */
final class ResourceHydrator
{
    /**
     * @param CustomFieldProviderInterface|null $customFields Knows the custom fields of the site. Without it, a
     *        resource reports no values of custom fields.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(
        private readonly ?CustomFieldProviderInterface $customFields = null,
        private readonly CustomFieldValues $customFieldValues = new CustomFieldValues(),
    ) {
    }

    /**
     * @param class-string<ResourceInterface> $resourceClass
     * @param array<string, mixed>             $data
     *
     * @since  __DEPLOY_VERSION__
     */
    public function hydrate(
        string $resourceClass,
        array $data,
        OperationType $operationType = OperationType::READ,
    ): ResourceInterface {
        $reflection = new \ReflectionClass($resourceClass);

        if (!$reflection->implementsInterface(ResourceInterface::class)) {
            throw new \InvalidArgumentException(\sprintf('%s is not a web service resource.', $resourceClass));
        }

        /** @var ResourceInterface $resource */
        $resource = $this->populate($reflection, $data, $operationType);

        return $resource;
    }

    /**
     * @param \ReflectionClass<object> $reflection
     * @param array<string, mixed>     $data
     */
    private function populate(\ReflectionClass $reflection, array $data, OperationType $operationType): object
    {
        $object = $reflection->newInstanceWithoutConstructor();

        if ($operationType === OperationType::UPDATE) {
            $this->unsetDeclaredDefaults($reflection, $object);
        }

        $data = $this->collectCustomFields($reflection, $data, $operationType);

        $additionalProperties       = $reflection->getAttributes(AdditionalProperties::class);
        $allowsAdditionalProperties = $additionalProperties !== []
            && $additionalProperties[0]->newInstance()->allowed;

        foreach ($data as $name => $value) {
            if (!$reflection->hasProperty($name)) {
                if ($allowsAdditionalProperties && $object instanceof BaseResource) {
                    $object->setAdditionalProperty($name, $value);
                    continue;
                }

                $this->skip($reflection, $name, 'is not declared');
                continue;
            }

            $property = $reflection->getProperty($name);

            if (!$property->isPublic() || $property->isStatic()) {
                continue;
            }

            // A client that writes a guarded property must hear about it, so this is the one case that is not skipped.
            if ($this->isGuardedWrite($property, $operationType)) {
                throw new \InvalidArgumentException(
                    \sprintf('Property %s is guarded and cannot be written.', $property->getName()),
                );
            }

            $rejection = $this->rejection($property, $operationType);

            if ($rejection !== null) {
                $this->skip($reflection, $name, $rejection);
                continue;
            }

            try {
                $property->setValue($object, $this->hydrateValue($property->getType(), $value, $operationType));
            } catch (\Throwable $exception) {
                $this->skip($reflection, $name, 'cannot be converted: ' . $exception->getMessage());
            }
        }

        return $object;
    }

    /**
     * Moves the values of custom fields a web service reports next to the fields of the record into the property
     * the resource keeps them in.
     *
     * The fields are asked for now and not taken from a description made earlier, so a field that was created in
     * the meantime is reported too.
     *
     * @param \ReflectionClass<object> $reflection
     * @param array<string, mixed>     $data
     *
     * @return array<string, mixed>
     */
    private function collectCustomFields(\ReflectionClass $reflection, array $data, OperationType $operationType): array
    {
        if ($this->customFields === null || !\in_array($operationType, [OperationType::READ, OperationType::LIST], true)) {
            return $data;
        }

        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            $attributes = $property->getAttributes(CustomFields::class);

            if ($attributes === []) {
                continue;
            }

            $values = [];

            foreach ($this->customFields->getFields($attributes[0]->newInstance()->context) as $field) {
                // A field named like a field of the record cannot be told apart in what the web service reports
                if (!\array_key_exists($field->name, $data) || $reflection->hasProperty($field->name)) {
                    continue;
                }

                $values[$field->name] = $this->customFieldValues->fromWebService($data[$field->name], $field->schema);
                unset($data[$field->name]);
            }

            $data[$property->getName()] = $values;
        }

        return $data;
    }

    /**
     * @param \ReflectionClass<object> $reflection
     */
    private function unsetDeclaredDefaults(\ReflectionClass $reflection, object $object): void
    {
        foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            if (!$property->isStatic() && $property->isInitialized($object)) {
                unset($object->{$property->getName()});
            }
        }
    }

    private function isGuardedWrite(\ReflectionProperty $property, OperationType $operationType): bool
    {
        $guarded = $property->getAttributes(Guarded::class);

        return \in_array($operationType, [OperationType::CREATE, OperationType::UPDATE], true)
            && $guarded !== []
            && $guarded[0]->newInstance()->appliesTo($operationType);
    }

    /**
     * Returns why the property must not be set in this operation, or null when it may be.
     */
    private function rejection(\ReflectionProperty $property, OperationType $operationType): ?string
    {
        $hiddenAttributes = $property->getAttributes(Hidden::class);

        if ($hiddenAttributes !== [] && $hiddenAttributes[0]->newInstance()->appliesTo($operationType)) {
            return \sprintf('is not available in the %s operation', $operationType->name);
        }

        return null;
    }

    /**
     * @param \ReflectionClass<object> $reflection
     */
    private function skip(\ReflectionClass $reflection, string|int $name, string $reason): void
    {
        Log::add(
            \sprintf('Web service property %s::$%s skipped: it %s.', $reflection->getName(), $name, $reason),
            Log::WARNING,
            'webservices',
        );
    }

    private function hydrateValue(?\ReflectionType $type, mixed $value, OperationType $operationType): mixed
    {
        if ($value === null || !$type instanceof \ReflectionNamedType) {
            return $value;
        }

        $typeName = $type->getName();

        if ($type->isBuiltin()) {
            return $this->convertBuiltin($typeName, $value, $operationType);
        }

        if (is_a($typeName, \DateTimeImmutable::class, true)) {
            return $this->hydrateDate($value);
        }

        if (is_a($typeName, \BackedEnum::class, true)) {
            return $typeName::from($value);
        }

        if (\is_array($value) && class_exists($typeName)) {
            $nested = new \ReflectionClass($typeName);

            if (!$nested->isAbstract() && !$nested->isInterface() && !$nested->isEnum()) {
                return $this->populate($nested, $value, $operationType);
            }
        }

        return $value;
    }

    /**
     * Applies the conversions a JSON:API document needs: its identifiers are strings, and an object arrives as an
     * associative array. Values are only converted when reading.
     */
    private function convertBuiltin(string $typeName, mixed $value, OperationType $operationType): mixed
    {
        if ($typeName === 'object' && \is_array($value)) {
            return (object) $value;
        }

        if (!\in_array($operationType, [OperationType::READ, OperationType::LIST], true) || !\is_string($value)) {
            return $value;
        }

        return match (true) {
            $typeName === 'int' && preg_match('/^-?\d+$/', $value) === 1 => (int) $value,
            $typeName === 'float' && is_numeric($value)                  => (float) $value,
            default                                                      => $value,
        };
    }

    /**
     * Reads a stored date as UTC. An empty value and Joomla's zero-date sentinel mean "no date".
     */
    private function hydrateDate(mixed $value): ?\DateTimeImmutable
    {
        if ($value instanceof \DateTimeImmutable) {
            return $value;
        }

        if (!\is_string($value) || $value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        return new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
    }
}
