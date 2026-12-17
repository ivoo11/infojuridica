    <!-- NAV -->
<nav class="main-nav" id="mainNav" aria-label="Secciones">
    <div class="nav-inner">

        <a href="/justicia/">Justicia</a>
        <a href="/profesion/">Profesión</a>
        <a href="/colegiatura/">Colegiatura</a>
        <a href="/universidades/">Universidades</a>
        <a href="/agenda/">Agenda</a>
        <a href="<?= ij_e(ij_opinion_url()) ?>">Opinión</a>



    </div>
</nav>

<div class="search-panel" id="searchPanel" hidden>

    <div>

        <form
            class="search-form"
            action="/buscar/"
            method="get"
        >

            <div class="search-field">

                <label class="search-label" for="searchInput">
                    Buscar noticias
                </label>

                <input
                    id="searchInput"
                    type="search"
                    name="q"
                    placeholder="Buscar noticias..."
                    autocomplete="off"
                >

            </div>

            <button
                class="search-submit"
                type="submit"
                aria-label="Buscar noticias"
            >
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5"/></svg>
            </button>

        </form>

    </div>

</div>
