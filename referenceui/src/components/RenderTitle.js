import React from "react";

export default class RenderTitle extends React.Component {
  render() {
    const result = this.props.result;
    let title = result.title.snippet.includes('<em>') ? result.title.snippet : result.title.raw;
    return (
      <span className="sui-result__title"
        dangerouslySetInnerHTML={{ __html: title }}
      />
    )
  }
}
