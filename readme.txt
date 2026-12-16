=== Google Fotos – Álbum (Grupo Perussi) ===
Contributors: Grupo Perussi
Tags: google fotos, álbum, galeria, fotos
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Mostra todas as fotos de um álbum público do Google Fotos a partir da URL do álbum, com vários modos de exibição.

== Description ==

No editor de páginas e postagens há um botão **Google Fotos**: ao abrir, aparece o campo para colar a URL do álbum público e escolher como ele deve aparecer:

* **Grade** — fotos lado a lado, em colunas
* **Mosaico** — fotos com alturas variadas
* **Carrossel** — foto grande com miniaturas embaixo
* **Slideshow** — foto grande que passa sozinha
* **Lista** — uma foto por linha, grande

Também dá para escolher o número de colunas, limitar a quantidade de fotos, inverter a ordem, ampliar ao clicar (lightbox), mostrar o título do álbum e mostrar o link para o álbum no Google Fotos.

O álbum precisa estar compartilhado por link no Google Fotos. Vídeos do álbum aparecem pela imagem de capa.

Desenvolvido por **Grupo Perussi — https://grupoperussi.cloud**

== Installation ==

1. No painel do WordPress, vá em Plugins > Adicionar novo > Enviar plugin.
2. Envie o arquivo ZIP e ative o plugin.
3. Edite uma página ou postagem e clique no botão **Google Fotos** (ou adicione o bloco **Google Fotos**).
4. Cole a URL do álbum público, escolha o modo de exibição e insira.

== Frequently Asked Questions ==

= Como pego a URL do álbum? =
No Google Fotos, abra o álbum, toque em Compartilhar e copie o link (começa com https://photos.app.goo.gl/).

= Posso usar shortcode? =
Sim: `[google_fotos url="https://photos.app.goo.gl/..." modo="grade" colunas="3"]`. Modos: grade, mosaico, carrossel, slideshow e lista.

= As fotos novas do álbum aparecem sozinhas? =
Sim. A lista de fotos fica em cache pelo tempo definido em Configurações > Google Fotos (padrão: 6 horas) e depois é buscada de novo.

== Changelog ==

= 1.0.2 =
* Crédito "Feito por Grupo Perussi — grupoperussi.cloud" no painel de inclusão, igual aos demais plugins.

= 1.0.1 =
* Com limite de fotos, a exibição mostra o botão "mostrar mais...": cada clique revela mais um lote na quantidade do limite, até mostrar todas as fotos do álbum. Vale para grade, mosaico, lista, carrossel e slideshow.

= 1.0.0 =
* Primeira versão: botão "Google Fotos" no editor (bloco e editor clássico), campo para a URL do álbum público e modos de exibição grade, mosaico, carrossel, slideshow e lista, com lightbox, cache e página de configurações.
