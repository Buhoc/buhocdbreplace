<div class="buhoc-admin">
  <header class="bs-header"><img src="{$bdr.logo|escape:'htmlall':'UTF-8'}" alt="Buhoc"><div><span class="bs-eyebrow">{l s='BUHOC · DATABASE' mod='buhocdbreplace'} · v{$bdr.version|escape:'htmlall':'UTF-8'}</span><h1>{l s='Search & replace in the database' mod='buhocdbreplace'}</h1></div><span class="bs-shop">{$bdr.shop|escape:'htmlall':'UTF-8'}</span></header>

  {foreach $bdr.messages as $message}
    <div class="alert alert-{$message.type|escape:'htmlall':'UTF-8'}">{$message.text|escape:'htmlall':'UTF-8'}</div>
  {/foreach}

  <form method="post" action="{$bdr.action|escape:'htmlall':'UTF-8'}">
    <div class="bdr-card">
      <h2>{l s='What to replace' mod='buhocdbreplace'}</h2>
      <div class="bdr-grid">
        <div class="bdr-field">
          <label for="bdr-search">{l s='Text to search for' mod='buhocdbreplace'}</label>
          <input id="bdr-search" type="text" name="search" class="form-control bdr-mono" value="{$bdr.values.search|escape:'htmlall':'UTF-8'}" required>
          <small>{l s='Exact match, case-sensitive. Example: http://old-domain.com' mod='buhocdbreplace'}</small>
        </div>
        <div class="bdr-field">
          <label for="bdr-replace">{l s='Replace with' mod='buhocdbreplace'}</label>
          <input id="bdr-replace" type="text" name="replace" class="form-control bdr-mono" value="{$bdr.values.replace|escape:'htmlall':'UTF-8'}">
          <small>{l s='Leave it empty to delete the text.' mod='buhocdbreplace'}</small>
        </div>
      </div>
      <div class="bdr-grid" style="margin-top:14px">
        <div class="bdr-field">
          <label><input type="checkbox" name="all_tables" value="1"{if $bdr.values.all_tables} checked{/if}> {l s='Also search tables without the prefix' mod='buhocdbreplace'} <code>{$bdr.prefix|escape:'htmlall':'UTF-8'}</code></label>
          <small>{l s='Only if other applications share this database and you want to change them too.' mod='buhocdbreplace'}</small>
        </div>
        <div class="bdr-field">
          <label for="bdr-excluded">{l s='Tables to skip' mod='buhocdbreplace'}</label>
          <textarea id="bdr-excluded" name="excluded" rows="3" class="form-control bdr-mono">{$bdr.values.excluded|escape:'htmlall':'UTF-8'}</textarea>
          <small>{l s='One per line, with or without the prefix. By default, logs and statistics.' mod='buhocdbreplace'}</small>
        </div>
      </div>
      <div class="bdr-actions">
        <button type="submit" name="submitBuhocdbreplacePreview" value="1" class="btn btn-primary"><i class="material-icons">search</i> {l s='Preview' mod='buhocdbreplace'}</button>
        <span class="bdr-summary">{l s='The preview changes nothing: it lists every column where the text appears.' mod='buhocdbreplace'}</span>
      </div>
    </div>

    {if $bdr.preview && $bdr.preview.columns}
      <div class="bdr-card">
        <h2>{l s='Preview' mod='buhocdbreplace'}</h2>
        <p class="bdr-summary">{l s='%1$s occurrences in %2$s rows and %3$s columns.' sprintf=[$bdr.preview.occurrences, $bdr.preview.rows, $bdr.preview.n_columns] mod='buhocdbreplace'}</p>
        <table class="table bdr-table">
          <thead><tr><th>{l s='Table' mod='buhocdbreplace'}</th><th>{l s='Column' mod='buhocdbreplace'}</th><th>{l s='Rows' mod='buhocdbreplace'}</th><th>{l s='Example (before / after)' mod='buhocdbreplace'}</th></tr></thead>
          <tbody>
            {foreach $bdr.preview.columns as $col}
              <tr>
                <td class="bdr-mono">{$col.table|escape:'htmlall':'UTF-8'}</td>
                <td class="bdr-mono">{$col.column|escape:'htmlall':'UTF-8'}
                  {if $col.serialized}<br><span class="bdr-tag">{l s='%s serialized' sprintf=[$col.serialized] mod='buhocdbreplace'}</span>{if !$col.has_key} <span class="bdr-tag">{l s='no primary key: skipped' mod='buhocdbreplace'}</span>{/if}{/if}
                </td>
                <td>{$col.rows|escape:'htmlall':'UTF-8'}</td>
                <td>
                  {foreach $col.samples as $sample}
                    <div class="bdr-sample">{$sample.before|escape:'htmlall':'UTF-8'}</div>
                    <div class="bdr-sample bdr-after">{$sample.after|escape:'htmlall':'UTF-8'}</div>
                  {/foreach}
                </td>
              </tr>
            {/foreach}
          </tbody>
        </table>

        <div class="bdr-run">
          {if $bdr.super_admin}
            <label><input type="checkbox" name="backup_done" value="1"> {l s='I have a recent backup of the database. The replacement cannot be undone.' mod='buhocdbreplace'}</label>
            <div class="bdr-actions">
              <button type="submit" name="submitBuhocdbreplaceRun" value="1" class="btn btn-danger" onclick="return confirm(this.dataset.confirm);" data-confirm="{l s='Replace the text in the database now?' mod='buhocdbreplace'}"><i class="material-icons">find_replace</i> {l s='Replace now' mod='buhocdbreplace'}</button>
            </div>
          {else}
            <div class="alert alert-info">{l s='Only a SuperAdmin can run the replacement.' mod='buhocdbreplace'}</div>
          {/if}
        </div>
      </div>
    {/if}

    {if $bdr.result && $bdr.result.skipped}
      <div class="bdr-card">
        <h2>{l s='Rows left untouched' mod='buhocdbreplace'}</h2>
        <p class="bdr-summary">{l s='Serialized values with objects, or in tables without a primary key. Review them by hand.' mod='buhocdbreplace'}</p>
        <div class="bdr-sample">{foreach $bdr.result.skipped as $item}{$item|escape:'htmlall':'UTF-8'}
{/foreach}</div>
      </div>
    {/if}
  </form>

  <div class="bdr-card">
    <h2>{l s='How it works' mod='buhocdbreplace'}</h2>
    <ul>
      <li>{l s='Searches every text column (CHAR, VARCHAR and TEXT) of the PrestaShop tables.' mod='buhocdbreplace'}</li>
      <li>{l s='Serialized PHP values are rewritten with their correct lengths, so they do not break like with a plain SQL REPLACE.' mod='buhocdbreplace'}</li>
      <li>{l s='After replacing, the PrestaShop cache is cleared and the change is saved in the logs.' mod='buhocdbreplace'}</li>
      <li>{l s='Typical uses: moving the shop to a new domain, changing http to https, or fixing a text repeated in many products.' mod='buhocdbreplace'}</li>
    </ul>
  </div>

  <footer class="bs-footer">{l s='Developed by' mod='buhocdbreplace'} <strong>Buhoc</strong> · {l s='DB Search & Replace' mod='buhocdbreplace'} {$bdr.version|escape:'htmlall':'UTF-8'} · <a href="https://www.buhoc.com/" target="_blank" rel="noopener">buhoc.com</a></footer>
</div>
