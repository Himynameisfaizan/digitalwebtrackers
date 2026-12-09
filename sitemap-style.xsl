<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
    xmlns:sm="http://www.sitemaps.org/schemas/sitemap/0.9">
<xsl:output method="html" version="1.0" encoding="UTF-8" indent="yes"/>

<xsl:template match="/">
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <title>XML Sitemap | Digital Web Trackers</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: #F6F7FC;
            color: #0F172A;
            line-height: 1.5;
        }
        .header {
            background: linear-gradient(135deg, #070913 0%, #141936 60%, #1E1652 100%);
            color: #FFFFFF;
            padding: 44px 24px;
            border-bottom: 3px solid #6338F6;
        }
        .wrap { max-width: 1120px; margin: 0 auto; }
        .badge {
            display: inline-block;
            background: rgba(99, 56, 246, 0.25);
            border: 1px solid rgba(139, 92, 246, 0.45);
            color: #C4B5FD;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            padding: 5px 13px;
            border-radius: 999px;
            margin-bottom: 12px;
        }
        .header h1 { font-size: 28px; font-weight: 800; margin-bottom: 8px; }
        .header p { color: #CBD5E1; font-size: 14.5px; max-width: 680px; }
        .stats {
            margin-top: 18px;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.14);
            padding: 8px 16px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 600;
        }
        .stats strong { color: #38BDF8; font-size: 16px; }
        .content { padding: 34px 24px 60px; }
        .card {
            background: #FFFFFF;
            border-radius: 18px;
            border: 1px solid rgba(15, 23, 42, 0.09);
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06);
            overflow-x: auto;
        }
        table { width: 100%; border-collapse: collapse; min-width: 680px; }
        thead th {
            text-align: left;
            padding: 15px 18px;
            background: #0F1328;
            color: #E2E8F0;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        tbody td {
            padding: 13px 18px;
            border-bottom: 1px solid rgba(15, 23, 42, 0.07);
            font-size: 13.5px;
            vertical-align: middle;
        }
        tbody tr:hover { background: #F8FAFF; }
        tbody tr:last-child td { border-bottom: none; }
        a.url-link {
            color: #4C23D8;
            font-weight: 600;
            text-decoration: none;
            word-break: break-all;
        }
        a.url-link:hover { color: #06B6D4; text-decoration: underline; }
        .num { color: #94A3B8; font-weight: 700; width: 46px; }
        .prio {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            background: #EEF2FF;
            color: #4C23D8;
            font-weight: 700;
            font-size: 12px;
        }
        .freq {
            text-transform: capitalize;
            color: #475569;
            font-weight: 500;
        }
        .date { color: #64748B; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .footer {
            text-align: center;
            margin-top: 22px;
            font-size: 12.5px;
            color: #64748B;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="wrap">
            <span class="badge">XML Sitemap &#8226; Search Engine Ready</span>
            <h1>Digital Web Trackers &#8212; Dynamic Sitemap</h1>
            <p>This XML Sitemap is generated dynamically from your live pages, services, blogs, and career roles using clean SEO URLs for Google Search Console &amp; Bing Webmaster Tools.</p>
            <div class="stats">
                Total Clean URLs Listed: <strong><xsl:value-of select="count(sm:urlset/sm:url)"/></strong>
            </div>
        </div>
    </div>

    <div class="content">
        <div class="wrap">
            <div class="card">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>URL</th>
                            <th>Priority</th>
                            <th>Change Freq</th>
                            <th>Last Modified</th>
                        </tr>
                    </thead>
                    <tbody>
                        <xsl:for-each select="sm:urlset/sm:url">
                            <tr>
                                <td class="num"><xsl:value-of select="position()"/></td>
                                <td>
                                    <a class="url-link" target="_blank">
                                        <xsl:attribute name="href"><xsl:value-of select="sm:loc"/></xsl:attribute>
                                        <xsl:value-of select="sm:loc"/>
                                    </a>
                                </td>
                                <td><span class="prio"><xsl:value-of select="sm:priority"/></span></td>
                                <td class="freq"><xsl:value-of select="sm:changefreq"/></td>
                                <td class="date"><xsl:value-of select="sm:lastmod"/></td>
                            </tr>
                        </xsl:for-each>
                    </tbody>
                </table>
            </div>
            <div class="footer">
                Generated dynamically by Digital Web Trackers &#8226; Sitemaps Protocol 0.9
            </div>
        </div>
    </div>
</body>
</html>
</xsl:template>
</xsl:stylesheet>
