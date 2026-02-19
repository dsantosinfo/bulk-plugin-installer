# Bulk Plugin Installer

[![WordPress version](https://img.shields.io/wordpress/plugin/wp-version/bulk-plugin-installer)](https://wordpress.org/plugins/bulk-plugin-installer/)
[![PHP version](https://img.shields.io/badge/PHP-7.4+-blue)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-GPLv2+-green)](https://opensource.org/licenses/GPL-2.0)
[![Version](https://img.shields.io/badge/version-1.0.3-orange)](https://github.com/dsantosinfo/bulk-plugin-installer)

[English](#english) | [Português](#português)

---

## English

### Description

**Bulk Plugin Installer** is a WordPress plugin that allows you to install multiple plugins at once using drag & drop. Perfect for developers, agencies, and freelancers who need to set up WordPress sites quickly.

### Features

- ✅ Drag & drop multiple plugin ZIP files
- ✅ Batch installation with queue processing
- ✅ Optional auto-activation after install
- ✅ Real-time installation status
- ✅ Detailed installation log
- ✅ Upload progress indicator
- ✅ Quick access button on Plugins page
- ✅ Secure and WordPress.org compliant

### Why This Plugin?

Setting up a new WordPress site often requires installing many plugins manually. This repetitive task wastes time and breaks workflow. Bulk Plugin Installer streamlines the process and boosts productivity.

### Installation

1. Upload the plugin to `/wp-content/plugins/` or install via the WordPress plugin directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to **Tools → Bulk Plugin Installer** or click **Bulk Install** on the Plugins page.
4. Drag and drop your plugin ZIP files.
5. Click **Install Plugins**.

### Requirements

- WordPress 6.0 or higher
- PHP 7.4 or higher
- WordPress filesystem access for plugin installation

### Frequently Asked Questions

#### Can I activate plugins automatically?
Yes. There is an option to auto-activate plugins after installation.

#### Is this plugin safe?
Yes. It uses WordPress core APIs and follows WordPress.org security guidelines.

#### Does it work on shared hosting?
Yes. The installation runs in a queue to avoid timeouts.

#### What happens if a plugin is already installed?
The plugin will detect it and skip the installation, optionally activating it if the auto-activate option is enabled.

#### Is there a limit on how many plugins I can install at once?
By default, the limit is 50 plugins per batch.

### Screenshots

1. Drag & drop upload area
2. Installation queue
3. Installation log
4. Bulk Install button on Plugins page

### Changelog

#### 1.0.3
- Added visual upload progress indicator with percentage
- Added "Bulk Install" button on Plugins page for quick access
- Improved upload feedback with file count display

#### 1.0.2
- Fixed fatal error with WP_Upgrader_Skin class loading
- Moved BPI_Skin to separate file for proper loading

#### 1.0.1
- Fixed class loading order issue

#### 1.0.0
- Initial release
- Bulk plugin upload via drag & drop
- Queue installation system
- Auto-activation option
- Real-time status and logs
- Full WordPress.org security compliance

### License

This plugin is licensed under the GPLv2 or later license. See [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html) for more details.

### Author

- **DSantos Info** - [Website](https://dsantosinfo.com.br) | [GitHub](https://github.com/dsantosinfo)

---

## Português

### Descrição

**Bulk Plugin Installer** é um plugin WordPress que permite instalar múltiplos plugins de uma vez usando arrastar e soltar. Perfeito para desenvolvedores, agências e freelancers que precisam configurar sites WordPress rapidamente.

### Recursos

- ✅ Arrastar e soltar múltiplos arquivos ZIP de plugins
- ✅ Instalação em lote com processamento em fila
- ✅ Ativação automática opcional após a instalação
- ✅ Status de instalação em tempo real
- ✅ Log detalhado de instalação
- ✅ Indicador de progresso de upload
- ✅ Botão de acesso rápido na página de Plugins
- ✅ Seguro e compatível com WordPress.org

### Por Que Este Plugin?

Configurar um novo site WordPress frequentemente requer instalar muitos plugins manualmente. Esta tarefa repetitiva desperdiça tempo e quebra o fluxo de trabalho. O Bulk Plugin Installer simplifica o processo e aumenta a produtividade.

### Instalação

1. Envie o plugin para `/wp-content/plugins/` ou instale através do diretório de plugins do WordPress.
2. Ative o plugin através do menu 'Plugins' do WordPress.
3. Vá para **Ferramentas → Bulk Plugin Installer** ou clique em **Instalação em Massa** na página de Plugins.
4. Arraste e solte seus arquivos ZIP de plugins.
5. Clique em **Instalar Plugins**.

### Requisitos

- WordPress 6.0 ou superior
- PHP 7.4 ou superior
- Acesso ao sistema de arquivos do WordPress para instalação de plugins

### Perguntas Frequentes

#### Posso ativar plugins automaticamente?
Sim. Há uma opção para ativar automaticamente os plugins após a instalação.

#### Este plugin é seguro?
Sim. Ele usa as APIs principais do WordPress e segue as diretrizes de segurança do WordPress.org.

#### Funciona em hospedagem compartilhada?
Sim. A instalação é executada em uma fila para evitar timeouts.

#### O que acontece se um plugin já estiver instalado?
O plugin detectará e pulará a instalação, ativando-o opcionalmente se a opção de ativação automática estiver habilitada.

#### Há um limite de quantos plugins posso instalar de uma vez?
Por padrão, o limite é de 50 plugins por lote.

### Changelog

#### 1.0.3
- Adicionado indicador visual de progresso de upload com porcentagem
- Adicionado botão "Instalação em Massa" na página de Plugins para acesso rápido
- Melhorado o feedback de upload com exibição de contagem de arquivos

#### 1.0.2
- Corrigido erro fatal com o carregamento da classe WP_Upgrader_Skin
- Movido BPI_Skin para arquivo separado para carregamento adequado

#### 1.0.1
- Corrigido problema de ordem de carregamento de classes

#### 1.0.0
- Lançamento inicial
- Upload em massa de plugins via arrastar e soltar
- Sistema de instalação em fila
- Opção de ativação automática
- Status em tempo real e logs
- Total conformidade com segurança do WordPress.org

### Licença

Este plugin é licenciado sob a licença GPLv2 ou posterior. Veja [LICENSE](https://www.gnu.org/licenses/gpl-2.0.html) para mais detalhes.

### Autor

- **DSantos Info** - [Website](https://dsantosinfo.com.br) | [GitHub](https://github.com/dsantosinfo)

---

## Contributing

Contributions are welcome! Feel free to open issues and pull requests on [GitHub](https://github.com/dsantosinfo/bulk-plugin-installer).

## Support

For support, please open an issue on [GitHub](https://github.com/dsantosinfo/bulk-plugin-installer/issues).
