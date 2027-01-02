<?php

declare(strict_types=1);

namespace backend\models;

/**
 * Dados de exemplo das empresas e dos eventos, até existirem as tabelas.
 */
class SampleData
{
    public static function companies(): array
    {
        $rows = [
            [1, 'Associação Horizonte', 'geral@horizonte.pt', '21/06/2025', 'APPROVED', 'www.horizonte.pt', 'Leiria', 'Associação de apoio à comunidade.'],
            [2, 'Câmara Municipal de Leiria', 'voluntariado@cm-leiria.pt', '16/11/2026', 'PENDING', 'www.cm-leiria.pt', 'Leiria', 'Entidade municipal responsável por iniciativas locais de voluntariado.'],
            [3, 'Grupo Sol', 'social@gruposol.pt', '18/11/2026', 'PENDING', 'www.gruposol.pt', 'Marinha Grande', 'Grupo empresarial com programa de responsabilidade social.'],
            [4, 'Refood Leiria', 'leiria@re-food.org', '02/10/2026', 'REJECTED', 'www.re-food.org', 'Leiria', 'Recolha e distribuição de excedentes alimentares.'],
            [5, 'Verde Futuro', 'geral@verdefuturo.pt', '11/09/2026', 'SUSPENDED', 'www.verdefuturo.pt', 'Pombal', 'Associação ambiental.'],
        ];
        $keys = ['id', 'name', 'email', 'date', 'status', 'website', 'location', 'description'];

        return array_map(fn (array $row) => array_combine($keys, $row), $rows);
    }

    public static function events(): array
    {
        $rows = [
            [1, 'Limpeza da praia', 'Associação Horizonte', 'Publicado', '24/11/2026'],
            [2, 'Banco alimentar', 'Câmara Municipal de Leiria', 'Rascunho', '28/11/2026'],
            [3, 'Plantação de árvores', 'Grupo Sol', 'Cancelado', '02/12/2026'],
            [4, 'Apoio a idosos', 'Associação Horizonte', 'Concluído', '10/11/2026'],
            [5, 'Recolha de roupa', 'Refood Leiria', 'Arquivado', '05/10/2026'],
            [6, 'Workshop de CV', 'Câmara Municipal de Leiria', 'Publicado', '12/12/2026'],
        ];
        $keys = ['id', 'title', 'company', 'status', 'date'];

        return array_map(fn (array $row) => array_combine($keys, $row), $rows);
    }
}