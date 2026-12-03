<script lang="ts">
  import { ChevronDown } from 'lucide-svelte';
  import type { HTMLInputAttributes } from 'svelte/elements';
  import { cn } from '@/lib/utils';

  type Props = Omit<
    HTMLInputAttributes,
    'type' | 'autocomplete' | 'onclick' | 'onfocus' | 'oninput' | 'onkeydown'
  > & {
    delay?: number;
    limit?: number;
    urlTemplate: string;
    value: string;
    onAccept?: (e: string) => void;
  };

  let {
    class: className,
    delay = 300,
    limit = 1,
    value = $bindable(),
    urlTemplate,
    onAccept,
    ...props
  }: Props = $props();

  let resultados = $state<string[]>([]);
  let abierto = $state(false);
  let buscando = $state(false);
  let indiceActivo = $state(-1);
  let contenedor: HTMLDivElement;
  let timeoutId: number;
  let solicitudId = 0;

  async function buscar(termino: string, forzar = false) {
    clearTimeout(timeoutId);

    if (!forzar && termino.trim().length < limit) {
      solicitudId++;
      buscando = false;
      resultados = [];
      indiceActivo = -1;

      return;
    }

    const id = ++solicitudId;
    buscando = true;

    try {
      const response = await fetch(
        urlTemplate.replace('%s', encodeURIComponent(termino)),
      );

      if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
      }

      const data = (await response.json()) as unknown;

      if (id !== solicitudId) {
        return;
      }

      resultados = Array.isArray(data) ? (data as string[]) : [];
      indiceActivo = resultados.length > 0 ? 0 : -1;
    } catch (error) {
      console.error('Error al buscar:', error);

      if (id === solicitudId) {
        resultados = [];
        indiceActivo = -1;
      }
    } finally {
      if (id === solicitudId) {
        buscando = false;
      }
    }
  }

  function buscarConDebounce(termino: string) {
    clearTimeout(timeoutId);
    buscando = false;

    if (termino.trim().length === 0) {
      buscar('', true);

      return;
    }

    if (termino.trim().length < limit) {
      solicitudId++;
      resultados = [];
      indiceActivo = -1;

      return;
    }

    timeoutId = setTimeout(() => {
      buscar(termino);
    }, delay);
  }

  function handleFocus() {
    if (abierto) {
      return;
    }

    abierto = true;
    buscar(value.trim(), true);
  }

  function handleClick() {
    if (abierto) {
      return;
    }

    abierto = true;
    buscar(value.trim(), true);
  }

  function handleInput(_event: Event) {
    abierto = true;
    buscarConDebounce(value);
  }

  function seleccionar(item: string) {
    value = item;
    resultados = [];
    indiceActivo = -1;
    abierto = false;
    onAccept?.(item);
  }

  function handleKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
      abierto = false;

      return;
    }

    if (event.key === 'ArrowDown') {
      event.preventDefault();

      if (!abierto) {
        abierto = true;
        buscar(value.trim(), true);

        return;
      }

      if (resultados.length === 0) {
        return;
      }

      indiceActivo = (indiceActivo + 1) % resultados.length;

      return;
    }

    if (event.key === 'ArrowUp') {
      event.preventDefault();

      if (!abierto || resultados.length === 0) {
        return;
      }

      indiceActivo = (indiceActivo - 1 + resultados.length) % resultados.length;

      return;
    }

    if (event.key === 'Enter') {
      if (abierto && indiceActivo >= 0 && resultados[indiceActivo]) {
        event.preventDefault();
        seleccionar(resultados[indiceActivo]);
      }

      return;
    }

    if (event.key === 'Tab') {
      abierto = false;
    }
  }

  function resaltar(texto: string): { texto: string; coincide: boolean }[] {
    if (!value.trim()) {
      return [{ texto, coincide: false }];
    }

    const busqueda = value.toLowerCase();
    const partes: { texto: string; coincide: boolean }[] = [];
    let indice = 0;

    for (const caracter of texto) {
      const coincide =
        indice < busqueda.length && caracter.toLowerCase() === busqueda[indice];

      if (coincide) {
        indice++;
      }

      const ultima = partes.at(-1);

      if (ultima && ultima.coincide === coincide) {
        ultima.texto += caracter;
      } else {
        partes.push({ texto: caracter, coincide });
      }
    }

    return partes;
  }

  $effect(() => {
    if (!abierto) {
      return;
    }

    const handlePointerDown = (event: PointerEvent) => {
      if (contenedor && !contenedor.contains(event.target as Node)) {
        abierto = false;
      }
    };

    window.addEventListener('pointerdown', handlePointerDown);

    return () => window.removeEventListener('pointerdown', handlePointerDown);
  });

  $effect(() => {
    return () => clearTimeout(timeoutId);
  });
</script>

<div class="relative max-w-80" bind:this={contenedor}>
  <div class="relative flex items-center">
    <input
      bind:value
      oninput={handleInput}
      onfocus={handleFocus}
      onclick={handleClick}
      onkeydown={handleKeydown}
      class={cn('input pr-14', className)}
      {...props}
      autocomplete="off"
      type="text"
    />
    {#if buscando}
      <span class="absolute right-7">⏳</span>
    {/if}
    <ChevronDown class="absolute right-2.5 size-4" />
  </div>

  {#if abierto && resultados.length > 0}
    <ul
      class="absolute inset-x-0 z-20 mt-1 max-h-48 overflow-y-auto rounded-box border border-base-200 bg-base-100 p-1 shadow-lg"
    >
      {#each resultados as item, idx (idx)}
        <li>
          <button
            type="button"
            class={cn(
              'flex w-full items-center rounded-md px-2 py-1.5 text-left',
              idx === indiceActivo ? 'bg-base-200' : 'hover:bg-base-200',
            )}
            onmousedown={(event) => event.preventDefault()}
            onmouseenter={() => (indiceActivo = idx)}
            onclick={() => seleccionar(item)}
          >
            <span>
              {#each resaltar(item) as parte, parteIdx (parteIdx)}
                {#if parte.coincide}
                  <span class="font-semibold text-emerald-600"
                    >{parte.texto}</span
                  >
                {:else}{parte.texto}{/if}
              {/each}
            </span>
          </button>
        </li>
      {/each}
    </ul>
  {/if}
</div>
