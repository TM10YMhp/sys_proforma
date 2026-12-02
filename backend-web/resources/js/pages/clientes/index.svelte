<script module lang="ts">
  import { index } from '@/routes/clientes';

  export const layout = {
    breadcrumbs: [
      {
        title: 'Clientes',
        href: index.url(),
      },
    ],
  };
</script>

<script lang="ts">
  import { Link, router, useForm } from '@inertiajs/svelte';
  import ClienteController from '@/actions/App/Http/Controllers/ClienteController';
  import AppHead from '@/components/AppHead.svelte';
  import SortSelect from '@/components/SortSelect.svelte';
  import { cleanPageUrl, cn } from '@/lib/utils';
  import { table } from '@/lib/variants';
  import type { Cliente } from '@/types/cliente';
  import type { LaravelPaginator } from '@/types/paginate';
  import type { Sort, SortOption } from '@/types/ui';

  type Props = {
    clientes: LaravelPaginator<Cliente>;
    sort: Sort;
  };
  let { clientes, sort }: Props = $props();

  const form = useForm();

  const sortOptions: SortOption[] = [
    { value: 'updated_at:desc', label: 'Actualizados recientemente' },
    { value: 'nombres:asc', label: 'Nombre A-Z' },
    { value: 'nombres:desc', label: 'Nombre Z-A' },
    { value: 'created_at:desc', label: 'Más recientes' },
    { value: 'created_at:asc', label: 'Más antiguos' },
  ];

  const handleSortChange = (value: string) => {
    const [field, direction] = value.split(':');

    if (!field || !direction) {
      return;
    }

    router.get(
      ClienteController.index.url(),
      { sort: field, direction },
      { preserveState: true, preserveScroll: true },
    );
  };

  const handleDelete = (cliente: Cliente) => {
    if (
      confirm(
        `Estas seguro que desea eliminar el cliente?:\n${formatClient(cliente)}`,
      )
    ) {
      form.delete(ClienteController.destroy.url(cliente.id));
    }
  };

  const formatClient = (cliente: Cliente) => {
    if (cliente.ruc) {
      return cliente.nombres;
    }

    return `${cliente.nombres}, ${cliente.apellido_primario} ${cliente.apellido_secundario}`;
  };
</script>

<AppHead title="Clientes" />

<div class="flex h-full flex-1 flex-col rounded-xl p-4 pt-0">
  <div class="sticky top-0 bg-background p-4 z-10 space-y-4">
    <Link href={ClienteController.create.url()} class="btn btn-primary w-fit">
      Nuevo Cliente
    </Link>
    <div class="flex flex-row items-center justify-between gap-4">
      <span class="text-gray-400"
        >Mostrando <span class="font-semibold text-white"
          >{clientes.from}-{clientes.to}</span
        >
        de
        <span class="text-white">{clientes.total}</span></span
      >
      <div class="flex flex-row items-center gap-2">
        <SortSelect
          value={`${sort.field}:${sort.direction}`}
          options={sortOptions}
          onchange={handleSortChange}
        />
        <div class="join">
          <Link
            prefetch="click"
            cacheFor="3m"
            href={clientes.prev_page_url!}
            class="join-item btn btn-soft">«</Link
          >
          {#each clientes.links as item (item.label)}
            {#if !item.label.includes('&laquo;') && !item.label.includes('&raquo;')}
              <Link
                prefetch="click"
                cacheFor="3m"
                href={cleanPageUrl(item.url)!}
                class={cn('join-item btn btn-soft', item.active && 'btn-active')}
                >{item.label}</Link
              >
            {/if}
          {/each}
          <Link
            prefetch="click"
            cacheFor="3m"
            href={clientes.next_page_url!}
            class="join-item btn btn-soft">»</Link
          >
        </div>
      </div>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class={table()}>
      <thead>
        <tr>
          <th>Id</th>
          <th>Nombres</th>
          <th>RUC/DNI</th>
          <th>Telefono</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        {#each clientes.data as item (item.id)}
          <tr>
            <th>{item.id}</th>
            <td class="text-nowrap">{formatClient(item)}</td>
            <td class="font-mono">{item.ruc || item.dni}</td>
            <td class="font-mono">{item.telefono}</td>
            <td class="flex flex-row gap-1">
              <Link href={ClienteController.edit(item.id)} class="btn btn-info">
                Editar
              </Link>
              <button
                disabled={form.processing}
                class="btn btn-error"
                onclick={() => handleDelete(item)}
              >
                Borrar
              </button>
            </td>
          </tr>
        {/each}
      </tbody>
    </table>
  </div>
</div>
