<center>
  <div class='FlagOuter' style='box-sizing:border-box; width:100%; max-width:1000px;'>
    <div class='FlagTitle' style='width:calc(100% - 8px);'>
      <div class='FlagTitleLeft'></div>
      <div class='FlagTitleMid' style='width:calc(100% - 28px);'>{TITLE}</div>
      <div class='FlagTitleRight' style='left:auto; right:0;'></div>
    </div>
    <div class='FlagInner'>
      <div style='overflow-x:auto;'>
        <table class='StatTable' cellpadding='4'>
          <caption>Level 51 or higher with at least 1,700 combined tradeskill points</caption>
          <thead>
            <tr>
              <th scope='col' class='ColumnHead'>{L_NAME}</th>
              <th scope='col' class='ColumnHead'>{L_GUILD}</th>
              <th scope='col' class='ColumnHead'>{L_LEVEL}</th>
              <th scope='col' class='ColumnHead'>{L_CLASS}</th>
              <th scope='col' class='ColumnHead'>Total</th>
              <th scope='col' class='ColumnHead'>Baking</th>
              <th scope='col' class='ColumnHead'>Tailoring</th>
              <th scope='col' class='ColumnHead'>Blacksmithing</th>
              <th scope='col' class='ColumnHead'>Fletching</th>
              <th scope='col' class='ColumnHead'>Brewing</th>
              <th scope='col' class='ColumnHead'>Jewelry Making</th>
              <th scope='col' class='ColumnHead'>Pottery</th>
            </tr>
          </thead>
          <tbody>
            <!-- BEGIN characters -->
            <tr>
              <td><a href="character.php?char={characters.NAME}{TLP}">{characters.NAME}</a></td>
              <td>{characters.GUILD_NAME}</td>
              <td>{characters.LEVEL}</td>
              <td>{characters.CLASS}</td>
              <td><strong>{characters.TOTAL}</strong></td>
              <td>{characters.BAKING}</td>
              <td>{characters.TAILORING}</td>
              <td>{characters.BLACKSMITHING}</td>
              <td>{characters.FLETCHING}</td>
              <td>{characters.BREWING}</td>
              <td>{characters.JEWELRY_MAKING}</td>
              <td>{characters.POTTERY}</td>
            </tr>
            <!-- END characters -->
          </tbody>
        </table>
      </div>
      {PAGINATION}
    </div>
  </div>
</center>
