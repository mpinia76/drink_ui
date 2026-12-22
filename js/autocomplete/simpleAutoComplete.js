/*
	Simple AutoComplete plugin for jQuery
	Author: Wellington Ribeiro
	Version: 1.0.0 (14/03/2010 12:02)
	Version: 1.1.0 (04/05/2010 13:05) - resolve problemas do ie6 sem necessidade de hacks, fecha o autocomplete ao clicar fora, insere automaticamente o atributo para não permitir o autocomplete do navegador.
	Copyright (c) 2008-2010 IdealMind ( www.idealmind.com.br )
	Licensed under the GPL license (http://blog.idealmind.com.br/projetos/simple-autocomplete-jquery-plugin/#license)

 * 
 * $('selector').simpleAutoComplete("ajax_query.php", {
 *	identifier: 'estado',
 *	extraParamFromInput: '#extra',
 *	attrCallBack: 'rel',
 *	autoCompleteClassName: 'autocomplete',
 *	selectedClassName: 'sel'
 * },calbackFunction);
 * 
 */

(function($){
	$.fn.extend(
	{
		simpleAutoComplete: function( page, options, callback )
		{
			if(typeof(page) == "undefined" )
			{
				alert("simpleAutoComplete: Debe especificar la p&aacute;gina de consulta.");
			}
			
			var classAC = 'autocomplete';
			var selClass = 'sel';
			var attrCB = 'rel';
			var attrLabel = 'label';
			var thisElement = $(this);

			$(":not(div." + classAC + ")").click(function(){
				$("div." + classAC).remove();
			});
			
			thisElement.attr("autocomplete","off");
			
			thisElement.keyup(function( ev )
			{
				var getOptions = { query: thisElement.val() }
				
				if( typeof(options) == "object" )
				{
					classAC = typeof( options.autoCompleteClassName ) != "undefined" ? options.autoCompleteClassName : classAC;
					selClass = typeof( options.selectedClassName ) != "undefined" ? options.selectedClassName : selClass;
					
					attrCB = typeof( options.attrCallBack ) != "undefined" ? options.attrCallBack : attrCB;
					if( typeof( options.identifier ) == "string" )
					getOptions.identifier = options.identifier;

					if( typeof( options.extraParamFromInput ) != "undefined" )
					getOptions.extraParam = $( options.extraParamFromInput ).val();
					
					attrLabel = typeof( options.attrLabel ) != "undefined" ? options.attrLabel : attrLabel;
					//attrLabel = "holaaaaaaaa";
					
				}

				kc = ( ( typeof( ev.charCode ) == 'undefined' || ev.charCode === 0 ) ? ev.keyCode : ev.charCode );
				key = String.fromCharCode(kc);

				//console.log(kc, key, ev );

				if (kc == 27)
				{
					$('div.' + classAC).remove();
				}
				
				//cambiamos para que se invoque a la búsqueda sólo al presionar enter
				//para no llamar tantas veces al servicio (cada vez que se ingresaba una letra).
				/*if (kc == 13)
				{
					$('div.' + classAC + ' li.' + selClass).trigger('click');
				}*/
				if (kc == 13)//if (key.match(/[a-zA-Z0-9_\- ]/) || kc == 8 || kc == 46)
				{
					//$('div.' + classAC + ' li.' + selClass).trigger('click');
					
					if( $('div.' + classAC + ' li.' + selClass).length > 0)
						$('div.' + classAC + ' li.' + selClass).trigger('click');
					else{
					
						$.get(page, getOptions, function(r)
								{
									$('div.' + classAC).remove();
									autoCompleteList = $('<div>').addClass(classAC).html(r);
									if (r != '')
									{
										autoCompleteList.insertAfter(thisElement);
										
										var position = thisElement.position();
										var height = thisElement.height();
										var width = thisElement.width();

										$('div.' + classAC).css({
											'top': ( height + position.top + 6 ) + 'px',
											'left': ( position.left )+'px',
											'margin': '0px'
										});
										
										$('div.' + classAC + ' ul').css({
											'margin-left': '0px'
										});
										
										$('div.' + classAC + ' li').each(function( n, el )
										{
											el = $(el);
											el.mouseenter(function(){
												$('div.' + classAC + ' li.' + selClass).removeClass(selClass);
												$(this).addClass(selClass);
											});
											el.click(function()
											{
												//thisElement.attr('value', el.text());
												thisElement.attr('value', el.attr(attrLabel).split('_*_'));
												
												if( typeof( callback ) == "function" ){
													if(el.attr(attrCB)!=undefined)
														callback( el.attr(attrCB).split('_*_') );
													else
														callback();
												}
												
												$('div.' + classAC).remove();
												thisElement.focus();
											});
										});
									}
								});
						
					}
					
				}
				if (kc == 38 || kc == 40){
					if ($('div.' + classAC + ' li.' + selClass).length == 0)
					{
						if (kc == 38)
						{
							$($('div.' + classAC + ' li')[$('div.' + classAC + ' li').length - 1]).addClass(selClass);
						} else {
							$($('div.' + classAC + ' li')[0]).addClass(selClass);
						}
					}
					else
					{
						sel = false;
						$('div.' + classAC + ' li').each(function(n, el)
						{
							el = $(el);
							if ( !sel && el.hasClass(selClass) )
							{
							el.removeClass(selClass);
							$($('div.' + classAC + ' li')[(kc == 38 ? (n - 1) : (n + 1))]).addClass(selClass);
							sel = true;
							}
						});
					}
				}
				if (thisElement.val() == '')
				{
					$('div.' + classAC).remove();
				}
			});

			// --- celulares (dic 2026) ---
			// La búsqueda se dispara sólo con Enter (kc 13). En el teclado del celular
			// la "flechita" suele ser "Siguiente": pasa al campo de al lado sin mandar
			// Enter, y no se buscaba nada.
			// 1) Pedimos al teclado la tecla "buscar" (que sí manda Enter).
			thisElement.attr("enterkeyhint", "search");
			// 2) En pantallas táctiles, si el texto cambió y se salió del campo
			//    (p.ej. con "Siguiente"), buscamos igual simulando el Enter.
			if ( ('ontouchstart' in window) || (navigator.maxTouchPoints > 0) )
			{
				thisElement.on('change', function()
				{
					if ( $.trim( thisElement.val() ) !== '' && $('div.' + classAC).length === 0 )
					{
						var enter = $.Event('keyup');
						enter.keyCode = 13;
						enter.which = 13;
						enter.charCode = 0;
						thisElement.trigger( enter );
					}
				});
			}
		}
	});
})(jQuery);
