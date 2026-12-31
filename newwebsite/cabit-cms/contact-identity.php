<?php
declare(strict_types=1);

/** Keep the registered office separate from the place clients visit by appointment. */
function cabit_contact_graph(array $schema): array
{
    $address = static fn(string $street, string $code): array => [
        '@type' => 'PostalAddress', 'streetAddress' => $street, 'postalCode' => $code,
        'addressLocality' => 'București', 'addressCountry' => 'RO',
    ];
    $company = [
        '@type' => 'Organization', '@id' => 'https://cab-it.ro/#organization',
        'name' => 'CAB-IT Expert', 'legalName' => 'CAB IT EXPERT SRL',
        'url' => 'https://cab-it.ro/', 'taxID' => '49972605',
        'email' => 'office@cab-it.ro', 'telephone' => '+40771532949',
        'identifier' => ['@type'=>'PropertyValue', 'propertyID'=>'Registrul Comerțului', 'value'=>'J2024008303400'],
        'address' => $address('Str. Humulești 131–135, sector 5', '052262'),
        'location' => [
            '@type'=>'Place', 'name'=>'CAB-IT Expert', 'description'=>'Întâlniri cu programare',
            'hasMap'=>'https://www.google.com/maps?cid=11937919600482450171',
            'address'=>$address('Intrarea Humulești 6A', '052267'),
        ],
    ];
    foreach ($schema['@graph'] as $i => $node) {
        if (($node['@id'] ?? '') === $company['@id']) {
            $schema['@graph'][$i] = $company + $node;
            return $schema;
        }
    }
    $schema['@graph'][] = $company;
    return $schema;
}
