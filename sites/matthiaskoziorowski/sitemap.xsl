<?xml version="1.0" encoding="UTF-8"?>
<!-- Darstellung der sitemap.xml im Browser. Suchmaschinen ignorieren diese Datei. -->
<xsl:stylesheet version="1.0"
  xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
  xmlns:sm="http://www.sitemaps.org/schemas/sitemap/0.9"
  xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
  xmlns:xhtml="http://www.w3.org/1999/xhtml" exclude-result-prefixes="sm image xhtml">
<xsl:output method="xml" encoding="UTF-8" indent="yes"/>
<xsl:template match="/">
<html xmlns="http://www.w3.org/1999/xhtml" lang="de">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<meta name="robots" content="noindex"/>
<title>Sitemap – Matthias Koziorowski</title>
<style>
:root{--ink:#0e0d0c;--paper:#f3f2ee;--text:#1c1a17;--mute:#6a655c;--line:#d9d5cb;--gold:#c8a46a;--gold-d:#8a6a2f}
*{box-sizing:border-box}
body{margin:0;background:var(--paper);color:var(--text);font:16px/1.55 "Jost",Arial,sans-serif}
header{background:var(--ink);color:#f1ece2;padding:34px 24px 30px}
header div{max-width:1100px;margin:0 auto}
header p{margin:0 0 8px;font-size:12px;letter-spacing:.26em;text-transform:uppercase;color:var(--gold)}
header h1{margin:0;font:400 clamp(34px,6vw,54px)/1.05 "Cormorant Garamond",Georgia,serif}
header h1 i{padding-left:.4em}
main{max-width:1100px;margin:0 auto;padding:28px 24px 60px}
.lead{color:var(--mute);max-width:70ch;margin:0 0 24px}
.n{display:flex;gap:24px;flex-wrap:wrap;margin:0 0 22px;font-size:14px;color:var(--mute)}
.n b{display:block;font:400 30px/1 "Cormorant Garamond",Georgia,serif;color:var(--text)}
table{width:100%;border-collapse:collapse;background:#fbfaf7;border:1px solid var(--line)}
th{font-size:12px;letter-spacing:.16em;text-transform:uppercase;color:var(--gold-d);text-align:left;padding:12px 14px;border-bottom:1px solid var(--line);font-weight:400}
td{padding:12px 14px;border-bottom:1px solid var(--line);vertical-align:top;font-size:15px}
tr:last-child td{border-bottom:0}
a{color:var(--text);text-decoration:none;border-bottom:1px solid var(--gold)}
a:hover{color:var(--gold-d)}
.l{display:inline-block;min-width:2.4em;padding:1px 7px;border:1px solid var(--line);font-size:12px;letter-spacing:.1em;text-align:center}
details{margin-top:2px}summary{cursor:pointer;color:var(--gold-d);font-size:14px}
details ul{margin:8px 0 0;padding-left:18px;font-size:13px;color:var(--mute);word-break:break-all}
.u{word-break:break-all}
@media (max-width:700px){th:nth-child(3),td:nth-child(3){display:none}}
</style>
</head>
<body>
<header><div><p>Sitemap</p><h1>Matthias <i>Koziorowski</i></h1></div></header>
<main>
<p class="lead">Übersicht aller Seiten der Website für Suchmaschinen: Deutsch und Englisch, mit dem Datum der letzten Änderung und den Fotos der jeweiligen Seite.</p>
<div class="n">
  <div><b><xsl:value-of select="count(sm:urlset/sm:url)"/></b>Adressen</div>
  <div><b><xsl:value-of select="count(sm:urlset/sm:url[not(contains(sm:loc,'/en/'))])"/></b>Deutsch</div>
  <div><b><xsl:value-of select="count(sm:urlset/sm:url[contains(sm:loc,'/en/')])"/></b>Englisch</div>
  <div><b><xsl:value-of select="count(sm:urlset/sm:url/image:image)"/></b>Bilder</div>
</div>
<table>
<thead><tr><th>Seite</th><th>Sprache</th><th>Geändert</th><th>Bilder</th></tr></thead>
<tbody>
<xsl:for-each select="sm:urlset/sm:url">
<tr>
  <td class="u"><a href="{sm:loc}"><xsl:value-of select="sm:loc"/></a></td>
  <td><span class="l"><xsl:choose><xsl:when test="contains(sm:loc,'/en/') or substring(sm:loc,string-length(sm:loc)-3)='/en/'">EN</xsl:when><xsl:otherwise>DE</xsl:otherwise></xsl:choose></span></td>
  <td><xsl:value-of select="substring(sm:lastmod,1,10)"/></td>
  <td>
    <xsl:choose>
      <xsl:when test="count(image:image) &gt; 0">
        <details><summary><xsl:value-of select="count(image:image)"/> Bild<xsl:if test="count(image:image) != 1">er</xsl:if></summary>
        <ul><xsl:for-each select="image:image"><li><a href="{image:loc}"><xsl:value-of select="image:loc"/></a></li></xsl:for-each></ul></details>
      </xsl:when>
      <xsl:otherwise>–</xsl:otherwise>
    </xsl:choose>
  </td>
</tr>
</xsl:for-each>
</tbody>
</table>
</main>
</body>
</html>
</xsl:template>
</xsl:stylesheet>
